<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * WP Forms Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for WP Forms. Embeds the selected WP Forms form via its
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
 * WP Forms Styler module class.
 *
 * @since 3.4.0
 */
class WP_Forms extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/wp-forms/';
	}

	/**
	 * Root CSS classname applied to the WPForms styler wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_wp_forms';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'wpforms';
	}

	/**
	 * Whether WP Forms is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return function_exists( 'wpforms' );
	}

	/**
	 * Render the WP Forms form HTML for the given form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw WP Forms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the WP Forms shortcode used to embed the selected form.
		 *
		 * @since 3.4.0
		 *
		 * @param string $shortcode The WP Forms shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_wpforms_form_shortcode',
			sprintf( '[wpforms id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render WP Forms validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="wpforms-error-container"><div class="wpforms-error">%s</div></div>',
			esc_html__( 'Please enter a valid email address.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render WP Forms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="wpforms-confirmation-container-full"><p>%s</p></div>',
			esc_html__( 'Thanks for contacting us! We will be in touch with you shortly.', 'squad-modules-for-divi' )
		);
	}
}
