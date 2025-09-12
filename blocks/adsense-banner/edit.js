import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, SelectControl, ToggleControl } from '@wordpress/components';
import { useEffect, useRef } from '@wordpress/element';

export default function Edit({ attributes, setAttributes }) {
	const {
		adType,
		adSlot,
		adFormat,
		responsive,
		showOnMobile,
	} = attributes;

	const blockProps = useBlockProps();

	const initializedRef = useRef(false);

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