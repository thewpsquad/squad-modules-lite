<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Ninja Forms Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Ninja Forms. Embeds the selected Ninja Forms form via its
 * shortcode and lets Divi style the form, fields, labels, placeholder, checkbox/radio,
 * submit button and messages through the declarative style groups in `module.json`.
 *
 * @since   3.4.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Modules\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

if ( ! class_exists( 'ET\Builder\Packages\Module\Module' ) ) {
	return;
}

use DiviSquad\Builder\Version5\Abstracts\Form_Styler;
use function do_shortcode;
use function esc_html__;

/**
 * Ninja Forms Styler module class.
 *
 * @since 3.4.0
 */
class Ninja_Forms extends Form_Styler {

	/**
	 * The field and textarea heights.
	 *
	 * Divi styles these fields natively, which covers everything except how tall they are —
	 * there is no decoration that sets a height on a native field element. The classic builder
	 * writes `height` and `line-height` on the single-line fields and `height` on the textarea,
	 * and this does the same, on the classes Ninja Forms renders.
	 *
	 * The base's own declarations come first, so the checkbox and radio colour it emits for
	 * every styler is not lost.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args The style arguments Divi passed.
	 *
	 * @return array<int, mixed>
	 */
	protected static function get_additional_styles( array $args ): array {
		$styles  = parent::get_additional_styles( $args );
		$attrs   = (array) ( $args['attrs'] ?? array() );
		$content = $attrs['field']['innerContent'] ?? array();

		if ( array() === (array) $content ) {
			return $styles;
		}

		$elements = $args['elements'];
		$order    = $args['orderClass'];

		return array_merge(
			$styles,
			array(
				$elements->style(
					array(
						'attrName'   => 'field',
						'styleProps' => array(
							'advancedStyles' => array(
								array(
									'componentName' => 'divi/common',
									'props'         => array(
										'selector'            => "{$order} .nf-field-element input:not([type=\"checkbox\"]):not([type=\"radio\"]):not([type=\"button\"]), {$order} .nf-field-element select",
										'attr'                => $content,
										'declarationFunction' => static function ( $params ) {
											$value  = (array) ( $params['attrValue'] ?? array() );
											$height = self::squad_field_height( (string) ( $value['fieldHeight'] ?? '' ) );

											// `line-height` too, as the classic builder does: a
											// taller input leaves its text at the top otherwise.
											return '' === $height ? '' : "height:{$height};line-height:{$height};";
										},
									),
								),
								array(
									'componentName' => 'divi/common',
									'props'         => array(
										'selector'            => "{$order} .nf-field-element textarea",
										'attr'                => $content,
										'declarationFunction' => static function ( $params ) {
											$value  = (array) ( $params['attrValue'] ?? array() );
											$height = self::squad_field_height( (string) ( $value['textareaHeight'] ?? '' ) );

											return '' === $height ? '' : "height:{$height};";
										},
									),
								),
							),
						),
					)
				),
			)
		);
	}

	/**
	 * A height as a CSS length, treating a bare number as pixels.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string
	 */
	protected static function squad_field_height( string $value ): string {
		$raw = trim( $value );

		if ( 1 === preg_match( '/^\d+(\.\d+)?$/', $raw ) ) {
			return "{$raw}px";
		}

		return self::sanitize_css_length( $raw );
	}

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/ninja-forms/';
	}

	/**
	 * Root CSS classname that scopes the Ninja Forms styler SCSS.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_ninja_forms';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'ninja_forms';
	}

	/**
	 * Whether Ninja Forms is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return function_exists( 'Ninja_Forms' );
	}

	/**
	 * Render the Ninja Forms form HTML for the given form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw Ninja Forms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the Ninja Forms shortcode used to embed the selected form.
		 *
		 * @since 3.4.0
		 *
		 * @param string $shortcode The Ninja Forms shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_ninja_forms_form_shortcode',
			sprintf( '[ninja_form id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render Ninja Forms validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div id="nf-form-errors-1" class="nf-form-errors" role="alert"><div class="nf-error-msg nf-error-0">%s</div></div>',
			esc_html__( 'Please complete all required fields.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render Ninja Forms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="nf-response-msg"><p>%s</p></div>',
			esc_html__( 'Thanks for submitting your form.', 'squad-modules-for-divi' )
		);
	}
}
