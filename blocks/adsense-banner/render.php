<?php

/**
 * Server-side render for the AdSense Banner block.
 */

defined('ABSPATH') || exit;

if (! sab_should_show_ads()) {
	return '';
}

$defaults = [
	'adType'        => 'display',
	'adSlot'        => get_option('sab_default_ad_slot', ''),
	'adFormat'      => get_option('sab_default_ad_format', 'auto'),
	'responsive'    => get_option('sab_default_ad_responsive', true),
	'showOnMobile'  => true,
];

$attrs = wp_parse_args($attributes, $defaults);
$client = get_option('sab_adsense_client_id', '');
if (empty($attrs['showOnMobile']) && function_exists('wp_is_mobile') && wp_is_mobile()) {
	return '';
}
if (empty($client) || empty($attrs['adSlot'])) {
	return ''; // sense client/slot no podem renderitzar unitat manual
}

$format = !empty($attrs['adFormat']) ? $attrs['adFormat'] : 'auto';
if ($attrs['adType'] === 'in-article') {
	$format = 'fluid';
}

$default_heights = [
	'rectangle' => ['desktop' => 250, 'mobile' => 250],
	'horizontal' => ['desktop' => 90, 'mobile' => 100],
	'vertical' => ['desktop' => 600, 'mobile' => 250],
	'auto' => ['desktop' => 280, 'mobile' => 250],
	'fluid' => ['desktop' => 280, 'mobile' => 250],
	'native' => ['desktop' => 300, 'mobile' => 250],
];
$defaults_for_format = $default_heights[$format] ?? $default_heights['auto'];

$min_height_desktop = array_key_exists('minHeightDesktop', $attrs) && is_numeric($attrs['minHeightDesktop'])
	? max(0, (int) $attrs['minHeightDesktop'])
	: $defaults_for_format['desktop'];
$min_height_mobile = array_key_exists('minHeightMobile', $attrs) && is_numeric($attrs['minHeightMobile'])
	? max(0, (int) $attrs['minHeightMobile'])
	: $defaults_for_format['mobile'];

$style_vars = sprintf(
	'--sab-ad-min-height:%dpx; --sab-ad-min-height-mobile:%dpx;',
	$min_height_desktop,
	$min_height_mobile
);

// Classe helper per CSS per amagar a mòbil si cal (implementació CSS a la teva theme/asset)
$classes = [
	'sab-adsense-block',
	'sab-adtype-' . sanitize_html_class($attrs['adType']),
	'sab-format-' . sanitize_html_class($format),
];
?>
<div <?php echo get_block_wrapper_attributes(); ?>>
	<div class="<?php echo esc_attr(implode(' ', $classes)); ?>" style="<?php echo esc_attr($style_vars); ?>" data-slot="<?php echo esc_attr($attrs['adSlot']); ?>">
		<ins class="adsbygoogle"
			style="display:block"
			data-ad-client="<?php echo esc_attr(get_option('sab_adsense_client_id', '')); ?>"
			data-ad-slot="<?php echo esc_attr($attrs['adSlot']); ?>"
			<?php if ($attrs['responsive']) echo 'data-full-width-responsive="true"'; ?>
			<?php if ($attrs['adType'] === 'in-article') echo 'data-ad-layout="in-article"'; ?>
			<?php if ($attrs['adType'] === 'in-article') echo 'data-ad-format="' . esc_attr($attrs['adFormat']) . '"'; ?>
			<?php if ($attrs['adType'] != 'in-article') echo 'data-ad-format="fluid"'; ?>>
		</ins>
		<script>
			(adsbygoogle = window.adsbygoogle || []).push({});
		</script>
	</div>
</div>
