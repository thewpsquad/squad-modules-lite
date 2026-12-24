<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Value-expansion callbacks for Divi 4 → Divi 5 attribute conversion.
 *
 * Divi converts a Divi 4 shortcode attribute to a Divi 5 attribute path using each
 * module's `conversion-outline.json`. That outline is a flat map, so two Divi 4 fields
 * that happen to target the same Divi 5 attribute both write to it and the last one
 * processed wins — including when it is the field the layout was not using.
 *
 * A `valueExpansionFunctionMap` entry is Divi's way out: the callback runs per attribute
 * and returning a `WP_Error` makes Divi skip that attribute entirely
 * ({@see ET\Builder\Packages\Conversion\Conversion::getAttrMap()}). Each method below
 * therefore returns the value when its field is the live one for the layout being
 * converted, and a `WP_Error` when a sibling field owns the destination instead.
 *
 * The outline JSON names these callbacks by their fully-qualified static-method string,
 * which Divi accepts because it checks `is_callable()` before consulting its own registry
 * of named functions. The browser-side conversion path cannot call a string, so the
 * matching JavaScript lives in each module's `index.ts`.
 *
 * @since   5.0.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Conversion;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use WP_Error;

/**
 * Divi 4 → Divi 5 value-expansion callbacks.
 *
 * @since 5.0.0
 */
class Value_Expansion {

	/**
	 * Keep `rating_upto_5` only when the layout is on the 0–5 scale.
	 *
	 * Divi 4 stores the two scales in separate attributes and shows whichever one
	 * `rating_scale` selects. Divi 5 keeps a single `rating`, so without this guard the
	 * unused scale's value overwrites the one the page was actually rendering.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value   The Divi 4 attribute value.
	 * @param array<string, mixed> $context Divi's conversion context (`attrs`, `desktopName`, …).
	 *
	 * @return mixed The value, or a `WP_Error` when the 0–10 scale is selected.
	 */
	public static function star_rating_upto_5( $value, array $context = array() ) {
		return self::keep_when( '5' === self::rating_scale( $context ), 'rating_upto_5' ) ?? $value;
	}

	/**
	 * Keep `rating_upto_10` only when the layout is on the 0–10 scale.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value   The Divi 4 attribute value.
	 * @param array<string, mixed> $context Divi's conversion context (`attrs`, `desktopName`, …).
	 *
	 * @return mixed The value, or a `WP_Error` when the 0–5 scale is selected.
	 */
	public static function star_rating_upto_10( $value, array $context = array() ) {
		return self::keep_when( '10' === self::rating_scale( $context ), 'rating_upto_10' ) ?? $value;
	}

	/**
	 * Keep `title_inline_position` only while the stars are laid out inline.
	 *
	 * Divi 4 remembers a left/right choice for the inline layout and a top/bottom choice
	 * for the stacked one; Divi 5 merges both into a single four-option `titlePosition`.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value   The Divi 4 attribute value.
	 * @param array<string, mixed> $context Divi's conversion context (`attrs`, `desktopName`, …).
	 *
	 * @return mixed The value, or a `WP_Error` when the stacked layout is selected.
	 */
	public static function star_rating_title_inline_position( $value, array $context = array() ) {
		return self::keep_when( 'inline-block' === self::stars_display_type( $context ), 'title_inline_position' ) ?? $value;
	}

	/**
	 * Keep `title_stacked_position` only while the stars are laid out stacked.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value   The Divi 4 attribute value.
	 * @param array<string, mixed> $context Divi's conversion context (`attrs`, `desktopName`, …).
	 *
	 * @return mixed The value, or a `WP_Error` when the inline layout is selected.
	 */
	public static function star_rating_title_stacked_position( $value, array $context = array() ) {
		return self::keep_when( 'block' === self::stars_display_type( $context ), 'title_stacked_position' ) ?? $value;
	}

	/**
	 * Keep a Flip Box direction only when its animation type is the one in use.
	 *
	 * Divi 4 offers a different set of directions per animation type and stores each set in
	 * its own attribute, showing whichever `flip_animation_type` selects. Divi 5 keeps one
	 * `direction`, so all four compete for it — and only the rotate/slide one was mapped at
	 * all, which is why a Diagonal or Open flip box came back facing the wrong way.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value   The Divi 4 attribute value.
	 * @param array<string, mixed> $context Divi's conversion context (`attrs`, `desktopName`, …).
	 *
	 * @return mixed The value, or a `WP_Error` when another animation type owns the setting.
	 */
	public static function flip_box_direction( $value, array $context = array() ) {
		$field = isset( $context['desktopName'] ) && is_string( $context['desktopName'] ) ? $context['desktopName'] : '';

		// Which animation types each of the four direction fields belongs to.
		$owners = array(
			'flip_animation_d_lr'    => array( 'diagonal' ),
			'flip_animation_d_bt'    => array( 'open' ),
			'flip_animation_d_lrbt'  => array( 'rotate', 'slide' ),
			'flip_animation_d_clrbt' => array( 'bounce', 'zoom-in', 'zoom-out', 'fold' ),
		);

		$attrs     = isset( $context['attrs'] ) && is_array( $context['attrs'] ) ? $context['attrs'] : array();
		$animation = isset( $attrs['flip_animation_type'] ) && is_scalar( $attrs['flip_animation_type'] )
			? (string) $attrs['flip_animation_type']
			: '';
		$animation = '' !== $animation ? $animation : 'rotate';

		return self::keep_when( in_array( $animation, $owners[ $field ] ?? array(), true ), $field ) ?? $value;
	}

	/**
	 * Keep a Glitch Text colour only when its effect is the one the layout renders.
	 *
	 * Divi 4 stores a primary/secondary colour pair for each of the five glitch effects and
	 * shows whichever pair `glitch_text_effect` selects, so ten attributes compete for the
	 * two Divi 5 keeps. Without this guard the last pair processed wins — usually one
	 * belonging to an effect the page is not using — and the conversion only ever carried
	 * effect one's pair across at all.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value   The Divi 4 attribute value.
	 * @param array<string, mixed> $context Divi's conversion context (`attrs`, `desktopName`, …).
	 *
	 * @return mixed The value, or a `WP_Error` when another effect's pair is the live one.
	 */
	public static function glitch_text_color( $value, array $context = array() ) {
		$field = isset( $context['desktopName'] ) && is_string( $context['desktopName'] ) ? $context['desktopName'] : '';

		// `glitch_color_primary_three` → `three`.
		$effect = '';
		if ( 1 === preg_match( '/^glitch_color_(?:primary|secondary)_([a-z]+)$/', $field, $matches ) ) {
			$effect = $matches[1];
		}

		return self::keep_when( '' !== $effect && self::glitch_effect( $context ) === $effect, $field ) ?? $value;
	}

	/**
	 * The layout's glitch effect, falling back to the Divi 4 default.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $context Divi's conversion context.
	 *
	 * @return string One of `one` … `five`.
	 */
	protected static function glitch_effect( array $context ): string {
		$attrs  = isset( $context['attrs'] ) && is_array( $context['attrs'] ) ? $context['attrs'] : array();
		$effect = isset( $attrs['glitch_text_effect'] ) && is_scalar( $attrs['glitch_text_effect'] ) ? (string) $attrs['glitch_text_effect'] : '';

		return '' !== $effect ? $effect : 'one';
	}

	/**
	 * The layout's rating scale, falling back to the Divi 4 default.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $context Divi's conversion context.
	 *
	 * @return string Either `5` or `10`.
	 */
	protected static function rating_scale( array $context ): string {
		$attrs = isset( $context['attrs'] ) && is_array( $context['attrs'] ) ? $context['attrs'] : array();
		$scale = isset( $attrs['rating_scale'] ) && is_scalar( $attrs['rating_scale'] ) ? (string) $attrs['rating_scale'] : '';

		return '' !== $scale ? $scale : '5';
	}

	/**
	 * The layout's stars display type, falling back to the Divi 4 default.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $context Divi's conversion context.
	 *
	 * @return string Either `inline-block` or `block`.
	 */
	protected static function stars_display_type( array $context ): string {
		$attrs = isset( $context['attrs'] ) && is_array( $context['attrs'] ) ? $context['attrs'] : array();
		$type  = isset( $attrs['stars_display_type'] ) && is_scalar( $attrs['stars_display_type'] ) ? (string) $attrs['stars_display_type'] : '';

		return '' !== $type ? $type : 'inline-block';
	}

	/**
	 * A skip signal when the field does not own its destination, or null to keep the value.
	 *
	 * Returning null lets the caller fall through to the value with `??`, which is safe
	 * here because Divi never asks us to convert a null attribute value.
	 *
	 * @since 5.0.0
	 *
	 * @param bool   $is_active   Whether this Divi 4 field is the live one for the layout.
	 * @param string $field_name  The Divi 4 field name, for the error message.
	 *
	 * @return WP_Error|null `WP_Error` to skip the attribute, null to keep it.
	 */
	protected static function keep_when( bool $is_active, string $field_name ): ?WP_Error {
		if ( $is_active ) {
			return null;
		}

		return new WP_Error(
			'divi_squad_conversion_inactive_attribute',
			sprintf(
				/* translators: %s: the Divi 4 attribute name that was skipped. */
				'The "%s" attribute is not the one this layout renders, so it is skipped rather than overwriting its Divi 5 counterpart.',
				$field_name
			)
		);
	}
}
