/**
 * Editor previews for the PHP-rendered theme blocks.
 *
 * These blocks render in PHP from Store Settings, so there is nothing to
 * serialise and nothing to type into. Without an editor script each one would
 * show as an empty grey box, and a client opening the page would reasonably
 * conclude the page was broken. ServerSideRender fetches the real markup, and
 * the sidebar says where the words are actually edited.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var ExternalLink = wp.components.ExternalLink;
	// The core shim unwraps the default export; older builds did not.
	var ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;

	var SETTINGS_URL = ( window.offlineopsPageBlocks && window.offlineopsPageBlocks.settingsUrl ) || '';

	var BLOCKS = [
		{ name: 'offlineops/contact-info',         title: 'تماس — اطلاعات', icon: 'phone',        align: 'wide', tab: 'contact' },
		{ name: 'offlineops/contact-form-section', title: 'تماس — فرم',      icon: 'feedback',     align: 'wide', tab: 'contact' },
		{ name: 'offlineops/contact-map',          title: 'تماس — نقشه',     icon: 'location-alt', align: 'wide', tab: 'contact' },
		{ name: 'offlineops/about-story',          title: 'درباره — داستان', icon: 'book',         align: 'wide', tab: 'about' },
		{ name: 'offlineops/about-values',         title: 'درباره — ارزش‌ها', icon: 'awards',       align: 'full', tab: 'about' },
		{ name: 'offlineops/about-cta',            title: 'درباره — فراخوان', icon: 'megaphone',    align: 'full', tab: 'about' },
		{ name: 'offlineops/site-header',          title: 'Header', icon: 'admin-home', tab: 'general' },
		{ name: 'offlineops/site-footer',          title: 'Footer', icon: 'align-wide', tab: 'general' },
		{ name: 'offlineops/slider',               title: 'اسلایدر صفحه اصلی', icon: 'images-alt2', align: 'wide', alignOptions: [ 'wide' ], tab: 'home', attrs: { autoplay: { type: 'boolean', default: true } } },
		{ name: 'offlineops/category-tiles',       title: 'کاشی‌های دسته‌بندی', icon: 'grid-view', align: 'wide', tab: 'home', attrs: { limit: { type: 'number', default: 6 } } },
		{ name: 'offlineops/features',             title: 'نوار مزیت‌ها', icon: 'awards', align: 'wide', tab: 'home' },
		{ name: 'offlineops/home-product-rows',    title: 'ردیف‌های محصولات صفحه اصلی', icon: 'screenoptions', align: 'full', tab: 'home', attrs: { slot: { type: 'integer' } } },
		{ name: 'offlineops/home-features',        title: 'بخش مزیت‌ها', icon: 'awards', align: 'full', tab: 'home' }
	];

	BLOCKS.forEach( function ( block ) {
		wp.blocks.registerBlockType( block.name, {
			apiVersion: 3,
			title: block.title,
			category: 'offlineops-sections',
			icon: block.icon,
			supports: block.align
				? { html: false, align: block.alignOptions || ( block.align === 'full' ? [ 'full' ] : [ 'wide', 'full' ] ) }
				: { html: false, inserter: false },
			attributes: block.align ? Object.assign( { align: { type: 'string', default: block.align } }, block.attrs ) : {},

			edit: function ( props ) {
				// Without this the preview's own links and inputs take the
				// click, and the block cannot be selected, moved or removed.
				var blockProps = useBlockProps();

				return el(
					wp.element.Fragment,
					null,
					el(
						InspectorControls,
						null,
						el(
							PanelBody,
							{ title: 'محتوای این بخش' },
							el( 'p', null, 'متن این بخش در «تنظیمات فروشگاه» ویرایش می‌شود، نه اینجا.' ),
							SETTINGS_URL
								? el(
									ExternalLink,
									{ href: SETTINGS_URL + '&tab=' + block.tab },
									'باز کردن تنظیمات فروشگاه'
								)
								: null
						)
					),
					el(
						'div',
						blockProps,
						el( 'div', { ref: function ( node ) { if ( node ) { node.inert = true; } } }, el( ServerSideRender, {
							block: block.name,
							attributes: props.attributes
						} ) )
					)
				);
			},

			// Dynamic: nothing to save into post content.
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp ) );
