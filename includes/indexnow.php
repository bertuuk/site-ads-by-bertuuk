<?php
/**
 * IndexNow integration.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'sab_indexnow_serve_key', 1 );
add_action( 'transition_post_status', 'sab_indexnow_handle_transition', 10, 3 );
add_action( 'post_updated', 'sab_indexnow_handle_update', 10, 3 );
add_action( 'trashed_post', 'sab_indexnow_handle_trashed', 10, 1 );
add_action( 'before_delete_post', 'sab_indexnow_handle_delete', 10, 1 );

/**
 * Check if IndexNow is enabled.
 */
function sab_indexnow_is_enabled() {
	return (bool) get_option( 'sab_indexnow_enabled', false );
}

/**
 * Get IndexNow key.
 */
function sab_indexnow_get_key() {
	$key = (string) get_option( 'sab_indexnow_key', '' );
	return trim( $key );
}

/**
 * Get IndexNow endpoint.
 */
function sab_indexnow_get_endpoint() {
	$endpoint = (string) get_option( 'sab_indexnow_endpoint', 'https://api.indexnow.org/indexnow' );
	if ( $endpoint === '' ) {
		$endpoint = 'https://api.indexnow.org/indexnow';
	}
	return $endpoint;
}

/**
 * Get IndexNow keyLocation override.
 */
function sab_indexnow_get_key_location() {
	return trim( (string) get_option( 'sab_indexnow_key_location', '' ) );
}

/**
 * Get allowed public post types.
 */
function sab_indexnow_get_allowed_post_types() {
	$saved  = get_option( 'sab_indexnow_post_types', [] );
	$public = get_post_types( [ 'public' => true ], 'names' );

	if ( ! is_array( $saved ) ) {
		$saved = [];
	}

	if ( empty( $saved ) ) {
		return array_values( $public );
	}

	return array_values( array_intersect( $saved, $public ) );
}

/**
 * Determine whether a post should be submitted.
 */
function sab_indexnow_is_post_allowed( $post ) {
	if ( ! $post instanceof WP_Post ) {
		$post = get_post( $post );
	}

	if ( ! $post ) {
		return false;
	}

	if ( wp_is_post_autosave( $post->ID ) || wp_is_post_revision( $post->ID ) ) {
		return false;
	}

	$post_type = $post->post_type;
	$allowed   = sab_indexnow_get_allowed_post_types();
	if ( ! in_array( $post_type, $allowed, true ) ) {
		return false;
	}

	$post_type_object = get_post_type_object( $post_type );
	if ( ! $post_type_object ) {
		return false;
	}

	if ( function_exists( 'is_post_type_viewable' ) ) {
		return is_post_type_viewable( $post_type_object );
	}

	return ! empty( $post_type_object->public );
}

/**
 * Serve the IndexNow key file at /{key}.txt.
 */
function sab_indexnow_serve_key() {
	$key = sab_indexnow_get_key();
	if ( $key === '' ) {
		return;
	}

	$request_uri = $_SERVER['REQUEST_URI'] ?? '';
	$path = wp_parse_url( $request_uri, PHP_URL_PATH );
	if ( ! is_string( $path ) ) {
		return;
	}

	$path = '/' . ltrim( $path, '/' );
	if ( $path !== '/' . $key . '.txt' ) {
		return;
	}

	nocache_headers();
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo $key;
	exit;
}

/**
 * Submit a URL to IndexNow with throttling.
 */
function sab_indexnow_maybe_submit_url( $url, $action = '' ) {
	if ( ! sab_indexnow_is_enabled() ) {
		return false;
	}

	$key = sab_indexnow_get_key();
	if ( $key === '' ) {
		return false;
	}

	$url = esc_url_raw( (string) $url );
	if ( $url === '' ) {
		return false;
	}

	$throttle_key = 'sab_indexnow_' . md5( $url );
	if ( get_transient( $throttle_key ) ) {
		return false;
	}

	$request_url = sab_indexnow_build_request_url( $url );
	if ( $request_url === '' ) {
		return false;
	}

	set_transient( $throttle_key, 1, 10 * MINUTE_IN_SECONDS );
	return sab_indexnow_submit_request_url( $request_url, $url, $action );
}

/**
 * Submit a URL to IndexNow (no throttling).
 */
function sab_indexnow_submit_url( $url, $action = '' ) {
	$request_url = sab_indexnow_build_request_url( $url );
	if ( $request_url === '' ) {
		return false;
	}

	return sab_indexnow_submit_request_url( $request_url, $url, $action );
}

/**
 * Submit a prebuilt IndexNow request URL.
 */
function sab_indexnow_submit_request_url( $request_url, $url, $action = '' ) {
	$response = wp_remote_get(
		$request_url,
		[
			'timeout'     => 5,
			'redirection' => 0,
		]
	);

	if ( is_wp_error( $response ) ) {
		sab_indexnow_add_log_entry( [
			'url'       => $url,
			'action'    => $action,
			'status'    => 'error',
			'message'   => $response->get_error_message(),
			'endpoint'  => sab_indexnow_get_endpoint(),
			'timestamp' => time(),
		] );
		sab_indexnow_log( 'Request failed: ' . $response->get_error_message() );
		return false;
	}

	$code = wp_remote_retrieve_response_code( $response );
	sab_indexnow_add_log_entry( [
		'url'       => $url,
		'action'    => $action,
		'status'    => $code,
		'message'   => '',
		'endpoint'  => sab_indexnow_get_endpoint(),
		'timestamp' => time(),
	] );
	if ( $code !== 200 && $code !== 202 ) {
		sab_indexnow_log( 'Unexpected response code: ' . $code );
	}

	return $code;
}

/**
 * Build the IndexNow request URL.
 */
function sab_indexnow_build_request_url( $url ) {
	$endpoint = sab_indexnow_get_endpoint();
	if ( $endpoint === '' ) {
		return '';
	}

	$key = sab_indexnow_get_key();
	if ( $key === '' ) {
		return '';
	}

	$params = [
		'url' => $url,
		'key' => $key,
	];

	$key_location = sab_indexnow_get_key_location();
	if ( $key_location !== '' ) {
		$params['keyLocation'] = $key_location;
	}

	return add_query_arg( $params, $endpoint );
}

/**
 * Log IndexNow warnings in debug mode.
 */
function sab_indexnow_log( $message ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( '[Site Ads][IndexNow] ' . $message );
	}
}

/**
 * Store a submission entry (keeps last 25).
 */
function sab_indexnow_add_log_entry( $entry ) {
	$log = get_option( 'sab_indexnow_log', [] );
	if ( ! is_array( $log ) ) {
		$log = [];
	}

	$defaults = [
		'url'       => '',
		'action'    => '',
		'status'    => '',
		'message'   => '',
		'endpoint'  => '',
		'timestamp' => time(),
	];

	$entry = wp_parse_args( $entry, $defaults );
	array_unshift( $log, $entry );
	$log = array_slice( $log, 0, 25 );

	update_option( 'sab_indexnow_log', $log, false );
}

/**
 * Get recent IndexNow submissions.
 */
function sab_indexnow_get_log() {
	$log = get_option( 'sab_indexnow_log', [] );
	if ( ! is_array( $log ) ) {
		return [];
	}

	return $log;
}

/**
 * Handle publish transitions.
 */
function sab_indexnow_handle_transition( $new_status, $old_status, $post ) {
	if ( $new_status !== 'publish' || $old_status === 'publish' ) {
		return;
	}

	if ( ! sab_indexnow_is_post_allowed( $post ) ) {
		return;
	}

	$url = get_permalink( $post );
	if ( $url ) {
		sab_indexnow_maybe_submit_url( $url, 'publish' );
	}
}

/**
 * Handle post updates.
 */
function sab_indexnow_handle_update( $post_id, $post_after, $post_before ) {
	if ( $post_before->post_status !== 'publish' || $post_after->post_status !== 'publish' ) {
		return;
	}

	if ( ! sab_indexnow_is_post_allowed( $post_after ) ) {
		return;
	}

	$url = get_permalink( $post_after );
	if ( $url ) {
		sab_indexnow_maybe_submit_url( $url, 'update' );
	}
}

/**
 * Handle trashed posts.
 */
function sab_indexnow_handle_trashed( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}

	if ( ! sab_indexnow_is_post_allowed( $post ) ) {
		return;
	}

	$url = get_permalink( $post );
	if ( $url ) {
		sab_indexnow_maybe_submit_url( $url, 'trash' );
	}
}

/**
 * Handle permanent deletions.
 */
function sab_indexnow_handle_delete( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}

	if ( ! sab_indexnow_is_post_allowed( $post ) ) {
		return;
	}

	$url = get_permalink( $post );
	if ( $url ) {
		sab_indexnow_maybe_submit_url( $url, 'delete' );
	}
}
