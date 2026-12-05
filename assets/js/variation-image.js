/**
 * RSFV: show the picked variation's image when the video is the first gallery slide.
 *
 * WooCommerce writes the variation image into the first gallery slide and the first
 * thumbnail, then slides back to slide 1. With the featured video first, that slide is
 * the video, so the image never showed. This points those three steps at the first
 * image slide instead. The video slide is left alone and stays in the gallery.
 *
 * Only the single-image path is changed. Variation galleries, themes with their own
 * gallery and galleries that don't start with a video run WooCommerce's code as is.
 */
( function ( $ ) {
	'use strict';

	if ( ! $ || ! $.fn || 'function' !== typeof $.fn.wc_variations_image_update ) {
		return;
	}

	var SLIDES = '.woocommerce-product-gallery__image, .woocommerce-product-gallery__image--placeholder';
	var SLIDE_CLASS = 'woocommerce-product-gallery__image';
	var HIDDEN_CLASS = 'rsfv-variation-skip';

	function isVideoSlide( el ) {
		var $el = $( el );
		return $el.is( '[data-rsfv-video]' ) || $el.find( '.rsfv-video, [data-rsfv-video]' ).length > 0;
	}

	function usesVariationGallery( $form ) {
		return 'function' === typeof $form.wc_variations_gallery_is_active && $form.wc_variations_gallery_is_active();
	}

	/**
	 * Index of the first image slide when the gallery starts with the video, else -1.
	 *
	 * @param {jQuery} $form Variations form.
	 * @return {number}
	 */
	function imageSlideIndex( $form ) {
		if ( usesVariationGallery( $form ) ) {
			return -1;
		}

		var $slides = $form.closest( '.product' ).find( '.images' ).first().find( SLIDES );

		if ( $slides.length < 2 || ! isVideoSlide( $slides[ 0 ] ) ) {
			return -1;
		}

		for ( var i = 1; i < $slides.length; i++ ) {
			if ( ! isVideoSlide( $slides[ i ] ) ) {
				return i;
			}
		}

		return -1;
	}

	/**
	 * Run one of WooCommerce's image functions with the video slides hidden from its
	 * "first slide" lookup, then move the thumbnail change to the image's thumbnail.
	 *
	 * @param {string} name   jQuery plugin name.
	 * @param {string} action 'set' or 'reset'.
	 */
	function retarget( name, action ) {
		var original = $.fn[ name ];

		$.fn[ name ] = function ( variation ) {
			var $form = this;
			var index = imageSlideIndex( $form );

			if ( index < 1 ) {
				return original.apply( this, arguments );
			}

			var $product = $form.closest( '.product' );
			var $videoSlides = $product.find( '.images' ).first().find( SLIDES ).slice( 0, index );
			var $nav = $product.find( '.flex-control-nav li' );
			var $videoThumb = $nav.eq( 0 ).find( 'img' );
			var $imageThumb = $nav.eq( index ).find( 'img' );
			var thumbBefore = $videoThumb.attr( 'src' );
			var result;

			$videoSlides.removeClass( SLIDE_CLASS ).addClass( HIDDEN_CLASS );

			try {
				result = original.apply( this, arguments );
			} finally {
				$videoSlides.removeClass( HIDDEN_CLASS ).addClass( SLIDE_CLASS );
			}

			if ( 'set' === action && $videoThumb.length && $videoThumb.attr( 'src' ) !== thumbBefore ) {
				// WooCommerce put the variation's thumbnail on the video's thumbnail.
				var variationThumb = $videoThumb.attr( 'src' );
				$videoThumb.wc_reset_variation_attr( 'src' );
				$imageThumb.wc_set_variation_attr( 'src', variationThumb );
			} else {
				// Reset, no variation image, or an image already in the gallery: the image's
				// thumbnail goes back to the product's own.
				$imageThumb.wc_reset_variation_attr( 'src' );
			}

			return result;
		};
	}

	retarget( 'wc_variations_image_update', 'set' );
	retarget( 'wc_variations_image_reset', 'reset' );

	// Slide to the image that changed, not back to the video.
	if ( 'function' === typeof $.fn.wc_maybe_trigger_slide_position_reset ) {
		var originalReset = $.fn.wc_maybe_trigger_slide_position_reset;

		$.fn.wc_maybe_trigger_slide_position_reset = function ( variation ) {
			var $form = $( this );
			var index = imageSlideIndex( $form );

			if ( index < 1 || ! variation || ! variation.image_id ) {
				return originalReset.apply( this, arguments );
			}

			var newImage = String( variation.image_id );
			var changed = $form.attr( 'current-image' ) !== newImage;
			var $gallery = $form.closest( '.product' ).find( '.images' ).first();

			$form.attr( 'current-image', newImage );

			if ( changed && $gallery.data( 'flexslider' ) ) {
				$gallery.flexslider( index );
			}
		};
	}
}( window.jQuery ) );
