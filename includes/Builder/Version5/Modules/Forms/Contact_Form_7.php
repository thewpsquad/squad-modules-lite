<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Contact Form 7 Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Contact Form 7. Embeds the selected CF7 form via its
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
 * Contact Form 7 Styler module class.
 *
 * @since 3.4.0
 */
class Contact_Form_7 extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/contact-form-7/';
	}

	/**
	 * Root CSS classname applied to the Contact Form 7 styler wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_cf7';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'cf7';
	}

	/**
	 * Whether Contact Form 7 is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return class_exists( 'WPCF7' );
	}

	/**
	 * Render the Contact Form 7 form HTML for the given form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw CF7 form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the Contact Form 7 shortcode used to embed the selected form.
		 *
		 * @since 3.4.0
		 *
		 * @param string $shortcode The CF7 shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_cf7_form_shortcode',
			sprintf( '[contact-form-7 id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render CF7 validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<form class="wpcf7-form failed"><div class="wpcf7-response-output" role="alert">%1$s</div><span class="wpcf7-not-valid-tip" aria-hidden="true">%2$s</span></form>',
			esc_html__( 'There was a problem with your submission. Please review the fields below.', 'squad-modules-for-divi' ),
			esc_html__( 'Please fill out this field.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render CF7 confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<form class="wpcf7-form sent"><div class="wpcf7-response-output" role="alert">%s</div></form>',
			esc_html__( 'Thank you for your message. It has been sent.', 'squad-modules-for-divi' )
		);
	}
}
