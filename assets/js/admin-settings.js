/* Store Settings screen: colour pickers and the logo media modal. */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.offlineops-color' ).wpColorPicker();

		$( '.offlineops-media' ).each( function () {
			var $wrap    = $( this ),
				$input   = $wrap.find( 'input[type=hidden]' ),
				$preview = $wrap.find( '.offlineops-media-preview' ),
				$clear   = $wrap.find( '.offlineops-media-clear' ),
				frame;

			$wrap.on( 'click', '.offlineops-media-pick', function ( e ) {
				e.preventDefault();

				if ( frame ) {
					frame.open();
					return;
				}

				frame = wp.media( {
					title:    'Select image',
					multiple: false,
					library:  { type: 'image' },
					button:   { text: 'Use this image' }
				} );

				frame.on( 'select', function () {
					var att = frame.state().get( 'selection' ).first().toJSON(),
						src = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;

					$input.val( att.id );
					$preview.html(
						$( '<img>', {
							src: src,
							alt: att.alt || '',
							css: { maxWidth: '200px', height: 'auto', display: 'block', marginBottom: '8px' }
						} )
					);
					$clear.show();
				} );

				frame.open();
			} );

			$clear.on( 'click', function ( e ) {
				e.preventDefault();
				$input.val( 0 );
				$preview.empty();
				$clear.hide();
			} );
		} );
	} );
}( jQuery ) );
