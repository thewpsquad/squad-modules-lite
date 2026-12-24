<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Forminator Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Forminator. Embeds the selected Forminator form via its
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
 * Forminator Styler module class.
 *
 * @since 3.4.0
 */
class Forminator extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/forminator/';
	}

	/**
	 * Root CSS classname that scopes the Forminator styler SCSS.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_forminator';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'forminator';
	}

	/**
	 * Whether Forminator is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return class_exists( 'Forminator_API' );
	}

	/**
	 * Render the Forminator form HTML for the given form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw Forminator form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the Forminator shortcode used to embed the selected form.
		 *
		 * @since 3.4.0
		 *
		 * @param string $shortcode The Forminator shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_forminator_form_shortcode',
			sprintf( '[forminator_form id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render Forminator validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="forminator-response-message forminator-error" aria-hidden="true"><label class="forminator-label--forminator-error">%1$s</label></div><span class="forminator-error-message">%2$s</span>',
			esc_html__( 'Please correct the errors above.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render Forminator confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="forminator-response-message forminator-success"><label class="forminator-label--forminator-success">%s</label></div>',
			esc_html__( 'Your form has been submitted.', 'squad-modules-for-divi' )
		);
	}
}
