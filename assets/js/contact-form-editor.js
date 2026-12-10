/**
 * Editor preview for the contact form block.
 *
 * The block renders in PHP because its markup carries a nonce, and a nonce
 * cannot be serialised into post content without expiring. A PHP-only block
 * with no editor script shows as an empty box, so the client opening the
 * contact page would see nothing where the form is. ServerSideRender asks
 * WordPress for the real markup instead.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	// The core shim unwraps the default export, but older builds did not.
	var ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;

	wp.blocks.registerBlockType( 'offlineops/contact-form', {
		apiVersion: 3,
		title: 'فرم تماس',
		description: 'پیام‌ها در «پیام‌های تماس» ذخیره می‌شوند.',
		category: 'offlineops-sections',
		icon: 'email-alt',
		supports: { html: false, align: [ 'wide' ] },

		edit: function ( props ) {
			// Clicks inside the preview would land on the real inputs rather
			// than select the block, leaving it impossible to move or delete.
			var blockProps = useBlockProps( { style: { pointerEvents: 'none' } } );

			return el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: 'offlineops/contact-form',
					attributes: props.attributes
				} )
			);
		},

		// Dynamic: there is nothing to serialise into post content.
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
