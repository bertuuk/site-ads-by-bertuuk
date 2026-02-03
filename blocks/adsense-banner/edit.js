import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, SelectControl, ToggleControl, RangeControl } from '@wordpress/components';
import { useEffect, useRef } from '@wordpress/element';

export default function Edit({ attributes, setAttributes }) {
	const {
		adType,
		adSlot,
		adFormat,
		responsive,
		showOnMobile,
		minHeightDesktop,
		minHeightMobile,
	} = attributes;

	const blockProps = useBlockProps();

	const initializedRef = useRef(false);
	const lastDefaultsRef = useRef(null);

	const getDefaultHeights = (type, format) => {
		const resolvedFormat = type === 'in-article' ? 'fluid' : (format || 'auto');
		const map = {
			rectangle: { desktop: 250, mobile: 250 },
			horizontal: { desktop: 90, mobile: 100 },
			vertical: { desktop: 600, mobile: 250 },
			auto: { desktop: 280, mobile: 250 },
			fluid: { desktop: 280, mobile: 250 },
			native: { desktop: 300, mobile: 250 },
		};
		return map[resolvedFormat] || map.auto;
	};

	// Preomplir només una vegada en inserir el bloc
	useEffect(() => {
		if (initializedRef.current) return;
		initializedRef.current = true;

		// Disponible gràcies a wp_localize_script
		const g = window.SAB_BLOCK_DEFAULTS || {};

		const next = {};
		if (adSlot === undefined && g.adSlot !== undefined) next.adSlot = g.adSlot;
		if (adFormat === undefined && g.adFormat !== undefined) next.adFormat = g.adFormat;
		if (responsive === undefined && g.responsive !== undefined) next.responsive = g.responsive;
		if (showOnMobile === undefined && g.showOnMobile !== undefined) next.showOnMobile = g.showOnMobile;

		if (Object.keys(next).length) setAttributes(next);
	}, []); // només un cop

	useEffect(() => {
		const defaults = getDefaultHeights(adType, adFormat);
		const prevDefaults = lastDefaultsRef.current;
		const hasDesktop = typeof minHeightDesktop === 'number';
		const hasMobile = typeof minHeightMobile === 'number';
		const desktopWasDefault = prevDefaults ? minHeightDesktop === prevDefaults.desktop : !hasDesktop;
		const mobileWasDefault = prevDefaults ? minHeightMobile === prevDefaults.mobile : !hasMobile;
		const next = {};

		if (!hasDesktop || desktopWasDefault) {
			next.minHeightDesktop = defaults.desktop;
		}
		if (!hasMobile || mobileWasDefault) {
			next.minHeightMobile = defaults.mobile;
		}

		if (Object.keys(next).length) {
			setAttributes(next);
		}
		lastDefaultsRef.current = defaults;
	}, [adType, adFormat]);
	const onChangeType = (value) => {
		const next = { adType: value };
		// Si in-article, forcem adFormat a 'fluid' i amaguem responsive
		if (value === 'in-article') {
			next.adFormat = 'fluid';
		}
		setAttributes(next);
	};
	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Ad Settings', 'site-ads-by-bertuuk')} initialOpen={true}>
					<SelectControl
						label={__('Ad Type', 'site-ads-by-bertuuk')}
						value={adType}
						options={[
							{ label: __('Display', 'site-ads-by-bertuuk'), value: 'display' },
							{ label: __('In-article', 'site-ads-by-bertuuk'), value: 'in-article' },
						]}
						onChange={onChangeType}
					/>
					<TextControl
						label={__('Ad Slot ID', 'site-ads-by-bertuuk')}
						help={__('Create the unit in AdSense and paste its slot ID.', 'site-ads-by-bertuuk')}
						value={adSlot || ''}
						onChange={(value) => setAttributes({ adSlot: value })}
						required
					/>

					{adType === 'display' && (
						<SelectControl
							label={__('Ad Format', 'site-ads-by-bertuuk')}
							value={adFormat}
							options={[
								{ label: 'auto', value: 'auto' },
								{ label: 'rectangle', value: 'rectangle' },
								{ label: 'horizontal', value: 'horizontal' },
								{ label: 'vertical', value: 'vertical' },
								{ label: 'fluid', value: 'fluid' },
								{ label: 'native', value: 'native' },
							]}
							onChange={(value) => setAttributes({ adFormat: value })}
						/>
					)}
					{adType === 'display' && (
						<ToggleControl
							label={__('Responsive (full width)', 'site-ads-by-bertuuk')}
							checked={!!responsive}
							onChange={(value) => setAttributes({ responsive: value })}
						/>
					)}
					<ToggleControl
						label={__('Show on mobile', 'site-ads-by-bertuuk')}
						checked={!!showOnMobile}
						onChange={(value) => setAttributes({ showOnMobile: value })}
					/>
					
				</PanelBody>
				<PanelBody title={__('Advanced Settings', 'site-ads-by-bertuuk')} initialOpen={false}>
					<RangeControl
						label={__('Min height (desktop)', 'site-ads-by-bertuuk')}
						value={minHeightDesktop}
						onChange={(value) => setAttributes({ minHeightDesktop: value })}
						min={0}
						max={800}
						__nextHasNoMarginBottom={true}
					/>
					<RangeControl
						label={__('Min height (mobile)', 'site-ads-by-bertuuk')}
						value={minHeightMobile}
						onChange={(value) => setAttributes({ minHeightMobile: value })}
						min={0}
						max={600}
						__nextHasNoMarginBottom={true}
					/>
				</PanelBody>
			</InspectorControls>

			<div {...blockProps}>
				<p><strong>{__('AdSense Banner Block', 'site-ads-by-bertuuk')}</strong></p>
				<p>{adType === 'in-article'
					? __('Type: In-article (fluid).', 'site-ads-by-bertuuk')
					: __('Type: Display', 'site-ads-by-bertuuk')
				}</p>
			</div>
		</>
	);
}
