<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Formidable Forms Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Formidable Forms. Embeds the selected Formidable Forms form via its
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
 * Formidable Forms Styler module class.
 *
 * @since 3.4.0
 */
class Formidable extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/formidable/';
	}

	/**
	 * Root CSS classname applied to the Formidable Forms styler wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_formidable';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'formidable';
	}

	/**
	 * Whether Formidable Forms is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return class_exists( 'FrmForm' );
	}

	/**
	 * Render the Formidable Forms form HTML for the given form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw Formidable Forms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the Formidable Forms shortcode used to embed the selected form.
		 *
		 * @since 3.4.0
		 *
		 * @param string $shortcode The Formidable Forms shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_formidable_form_shortcode',
			sprintf( '[formidable id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render Formidable Forms validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="frm_error_style" role="alert">%1$s</div><div class="frm_error" role="alert" id="frm_error_field_1">%2$s</div>',
			esc_html__( 'There was a problem with your submission.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render Formidable Forms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="frm_message" role="status">%s</div>',
			esc_html__( 'Thanks for your submission!', 'squad-modules-for-divi' )
		);
	}
}
