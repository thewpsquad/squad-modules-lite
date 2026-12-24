<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Everest Forms Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Everest Forms. Embeds the selected form via its shortcode
 * and lets Divi style the form, fields, labels, placeholder, checkbox/radio, submit button
 * and messages through the declarative style groups in `module.json`.
 *
 * @since   5.0.0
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
use function apply_filters;
use function do_shortcode;
use function esc_attr;
use function esc_html__;

/**
 * Everest Forms Styler module class.
 *
 * @since 5.0.0
 */
class Everest_Forms extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/everest-forms/';
	}

	/**
	 * Root CSS classname applied to the Everest Forms styler wrapper.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_everest_forms';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'everest_forms';
	}

	/**
	 * Whether Everest Forms is active.
	 *
	 * @since 5.0.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return defined( 'EVF_VERSION' );
	}

	/**
	 * Render the Everest Forms form HTML for the given form id.
	 *
	 * @since 5.0.0
	 *
	 * @param string               $form_id Raw Everest Forms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the Everest Forms shortcode used to embed the selected form.
		 *
		 * @since 5.0.0
		 *
		 * @param string $shortcode The Everest Forms shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_everest_forms_form_shortcode',
			sprintf( '[everest_form id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render Everest Forms validation (error) preview markup for the Visual Builder.
	 *
	 * Mirrors the two places Everest Forms reports a problem: the form-level notice from
	 * `templates/notices/error.php`, and the per-field `<label class="evf-error">` the
	 * shortcode renderer attaches to an invalid field
	 * (`includes/shortcodes/class-evf-shortcode-form.php`).
	 *
	 * @since 5.0.0
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="everest-forms-notice everest-forms-notice--error" role="alert">%1$s</div><div class="evf-field evf-field-text form-row everest-forms-invalid"><label class="evf-error">%2$s</label></div>',
			esc_html__( 'There was an error trying to submit your form. Please try again.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render Everest Forms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 5.0.0
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="everest-forms-notice everest-forms-notice--success" role="alert">%s</div>',
			esc_html__( 'Thanks for contacting us! We will be in touch with you shortly.', 'squad-modules-for-divi' )
		);
	}
}
