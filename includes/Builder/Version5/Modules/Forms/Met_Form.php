<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * MetForm Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for MetForm. Embeds the selected MetForm form via its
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
 * MetForm Styler module class.
 *
 * @since 3.4.0
 */
class Met_Form extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/metform/';
	}

	/**
	 * Root CSS classname applied to the MetForm styler wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_metform';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'metform';
	}

	/**
	 * Whether MetForm is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return class_exists( 'MetForm\\Plugin' );
	}

	/**
	 * Render the MetForm form HTML for the given form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw MetForm form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the MetForm shortcode used to embed the selected form.
		 *
		 * @since 3.4.0
		 *
		 * @param string $shortcode The MetForm shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_metform_form_shortcode',
			sprintf( '[metform form_id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render MetForm validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="mf-main-response-wrap mf-response-msg-wrap mf-error-res" data-show="1"><div class="mf-response-msg"><i class="fas fa-exclamation-triangle mf-alert-icon"></i><p>%1$s</p></div></div><span class="mf-error-message">%2$s</span>',
			esc_html__( 'Please fill out all required fields.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render MetForm confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="mf-main-response-wrap mf-response-msg-wrap" data-show="1"><div class="mf-response-msg"><i class="fas fa-check mf-success-icon"></i><p>%s</p></div></div>',
			esc_html__( 'Your form has been submitted.', 'squad-modules-for-divi' )
		);
	}
}
