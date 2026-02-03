<?php
/**
 * IndexNow tab content.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'sab_render_tab_indexnow', 'sab_render_tab_indexnow_content' );

function sab_render_tab_indexnow_content() {
	$enabled      = (bool) get_option( 'sab_indexnow_enabled', false );
	$key          = (string) get_option( 'sab_indexnow_key', '' );
	$endpoint     = (string) get_option( 'sab_indexnow_endpoint', 'https://api.indexnow.org/indexnow' );
	$key_location = (string) get_option( 'sab_indexnow_key_location', '' );
	$post_types   = get_option( 'sab_indexnow_post_types', [] );
	$public_types = get_post_types( [ 'public' => true ], 'objects' );

	if ( ! is_array( $post_types ) ) {
		$post_types = [];
	}

	if ( empty( $post_types ) ) {
		$post_types = array_keys( $public_types );
	}

	$endpoints = [
		'https://api.indexnow.org/indexnow'           => __( 'IndexNow (api.indexnow.org)', 'site-ads-by-bertuuk' ),
		'https://www.bing.com/indexnow'               => __( 'Bing', 'site-ads-by-bertuuk' ),
		'https://yandex.com/indexnow'                 => __( 'Yandex', 'site-ads-by-bertuuk' ),
		'https://indexnow.amazonbot.amazon/indexnow'  => __( 'Amazon', 'site-ads-by-bertuuk' ),
		'https://searchadvisor.naver.com/indexnow'    => __( 'Naver', 'site-ads-by-bertuuk' ),
		'https://search.seznam.cz/indexnow'           => __( 'Seznam.cz', 'site-ads-by-bertuuk' ),
		'https://indexnow.yep.com/indexnow'           => __( 'Yep', 'site-ads-by-bertuuk' ),
	];

	$key_file_url = '';
	if ( $key !== '' ) {
		$key_file_url = home_url( '/' . $key . '.txt' );
	}

	echo '<h2>' . esc_html__( 'IndexNow', 'site-ads-by-bertuuk' ) . '</h2>';
	echo '<p>' . esc_html__( 'Configure automatic IndexNow submissions for your public content.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '<div class="sab-help">';
	echo '<p>' . esc_html__( 'The key is used to verify site ownership. This plugin serves the key file automatically at the root URL, so you do not need to upload a physical file unless you set a custom Key Location.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</div>';

	echo '<form method="post" action="options.php">';
	settings_fields( 'sab_indexnow_settings_group' );
	do_settings_sections( 'sab_indexnow_settings_group' );

	echo '<table class="form-table" role="presentation">';

	// Enable IndexNow
	$checked = checked( $enabled, true, false );
	echo '<tr><th scope="row"><label for="sab_indexnow_enabled">' . esc_html__( 'Enable IndexNow', 'site-ads-by-bertuuk' ) . '</label></th>';
	echo '<td>';
	echo '<input type="checkbox" name="sab_indexnow_enabled" id="sab_indexnow_enabled" value="1" ' . $checked . ' />';
	echo '<p class="description">' . esc_html__( 'Send IndexNow notifications when content is published, updated, or deleted.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</td></tr>';

	// Key
	echo '<tr><th scope="row"><label for="sab_indexnow_key">' . esc_html__( 'IndexNow Key', 'site-ads-by-bertuuk' ) . '</label></th>';
	echo '<td>';
	echo '<div class="sab-inline-actions">';
	echo '<input type="text" name="sab_indexnow_key" id="sab_indexnow_key" class="regular-text" value="' . esc_attr( $key ) . '" />';
	echo '<button type="button" class="button" id="sab_indexnow_generate_key" data-length="32">' . esc_html__( 'Generate Key', 'site-ads-by-bertuuk' ) . '</button>';
	echo '</div>';
	echo '<p class="description">' . esc_html__( 'Use a unique key (8-128 chars: letters, numbers, hyphen). Click “Generate Key”, then save the settings.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</td></tr>';

	// Key file URL
	echo '<tr><th scope="row">' . esc_html__( 'Key File URL', 'site-ads-by-bertuuk' ) . '</th>';
	echo '<td>';
	echo '<div class="sab-inline-actions sab-indexnow-key-test" data-key="' . esc_attr( $key ) . '" data-url="' . esc_attr( $key_file_url ) . '">';
	if ( $key_file_url !== '' ) {
		echo '<code>' . esc_html( $key_file_url ) . '</code>';
	} else {
		echo '<em>' . esc_html__( 'Set a key to generate the URL.', 'site-ads-by-bertuuk' ) . '</em>';
	}
	echo '<button type="button" class="button" id="sab_indexnow_test_key">' . esc_html__( 'Test Key URL', 'site-ads-by-bertuuk' ) . '</button>';
	echo '<span class="sab-status" id="sab_indexnow_test_status"></span>';
	echo '</div>';
	echo '<p class="description">' . esc_html__( 'The key file must be accessible at this URL and contain only the key in plain text. This plugin serves it automatically at the root. If you need a different location, set it below and place the file there manually.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</td></tr>';

	// Endpoint
	echo '<tr><th scope="row"><label for="sab_indexnow_endpoint">' . esc_html__( 'IndexNow Endpoint', 'site-ads-by-bertuuk' ) . '</label></th>';
	echo '<td>';
	echo '<input type="url" name="sab_indexnow_endpoint" id="sab_indexnow_endpoint" class="regular-text" list="sab_indexnow_endpoint_list" value="' . esc_attr( $endpoint ) . '" />';
	echo '<datalist id="sab_indexnow_endpoint_list">';
	foreach ( $endpoints as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
	}
	echo '</datalist>';
	echo '<p class="description">' . esc_html__( 'Choose a default endpoint or enter a custom one.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</td></tr>';

	// Key location override
	echo '<tr><th scope="row"><label for="sab_indexnow_key_location">' . esc_html__( 'Key Location (optional)', 'site-ads-by-bertuuk' ) . '</label></th>';
	echo '<td>';
	echo '<input type="url" name="sab_indexnow_key_location" id="sab_indexnow_key_location" class="regular-text" value="' . esc_attr( $key_location ) . '" />';
	echo '<p class="description">' . esc_html__( 'Only set this if your key file is not at the root. Provide the full URL to the key file and make sure it is accessible.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</td></tr>';

	// Post types
	echo '<tr><th scope="row">' . esc_html__( 'Post Types', 'site-ads-by-bertuuk' ) . '</th>';
	echo '<td>';
	foreach ( $public_types as $type => $obj ) {
		$label = $obj->labels->singular_name ?? $obj->label ?? $type;
		$checked = in_array( $type, $post_types, true ) ? 'checked' : '';
		echo '<label><input type="checkbox" name="sab_indexnow_post_types[]" value="' . esc_attr( $type ) . '" ' . $checked . '> ' . esc_html( $label ) . '</label><br>';
	}
	echo '<p class="description">' . esc_html__( 'Select which public content types should be submitted to IndexNow.', 'site-ads-by-bertuuk' ) . '</p>';
	echo '</td></tr>';

	echo '</table>';

	submit_button( __( 'Save IndexNow Settings', 'site-ads-by-bertuuk' ) );

	echo '</form>';

	$log = function_exists( 'sab_indexnow_get_log' ) ? sab_indexnow_get_log() : [];

	echo '<h3>' . esc_html__( 'Recent Submissions', 'site-ads-by-bertuuk' ) . '</h3>';
	if ( empty( $log ) ) {
		echo '<p>' . esc_html__( 'No submissions yet.', 'site-ads-by-bertuuk' ) . '</p>';
		return;
	}

	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	echo '<table class="widefat striped sab-log-table">';
	echo '<thead><tr>';
	echo '<th>' . esc_html__( 'Date', 'site-ads-by-bertuuk' ) . '</th>';
	echo '<th>' . esc_html__( 'URL', 'site-ads-by-bertuuk' ) . '</th>';
	echo '<th>' . esc_html__( 'Action', 'site-ads-by-bertuuk' ) . '</th>';
	echo '<th>' . esc_html__( 'Status', 'site-ads-by-bertuuk' ) . '</th>';
	echo '</tr></thead>';
	echo '<tbody>';

	foreach ( $log as $entry ) {
		$timestamp = isset( $entry['timestamp'] ) ? (int) $entry['timestamp'] : 0;
		$url = isset( $entry['url'] ) ? (string) $entry['url'] : '';
		$action = isset( $entry['action'] ) ? (string) $entry['action'] : '';
		$status = $entry['status'] ?? '';
		$message = isset( $entry['message'] ) ? (string) $entry['message'] : '';

		$formatted_date = $timestamp ? date_i18n( $date_format . ' ' . $time_format, $timestamp ) : '-';

		if ( $status === 'error' && $message !== '' ) {
			$formatted_status = sprintf( '%s: %s', esc_html__( 'Error', 'site-ads-by-bertuuk' ), $message );
		} elseif ( $status !== '' ) {
			$formatted_status = (string) $status;
		} else {
			$formatted_status = '-';
		}

		echo '<tr>';
		echo '<td>' . esc_html( $formatted_date ) . '</td>';
		echo '<td><code>' . esc_html( $url ) . '</code></td>';
		echo '<td>' . esc_html( $action !== '' ? $action : '-' ) . '</td>';
		echo '<td>' . esc_html( $formatted_status ) . '</td>';
		echo '</tr>';
	}

	echo '</tbody></table>';
}
