<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Happyforms Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Happyforms. Embeds the selected form via its shortcode and
 * lets Divi style the form, fields, labels, description, placeholder, checkbox/radio, submit
 * button and messages through the declarative style groups in `module.json`.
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
 * Happyforms Styler module class.
 *
 * @since 5.0.0
 */
class Happyforms extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/happyforms/';
	}

	/**
	 * Root CSS classname applied to the Happyforms styler wrapper.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_happyforms';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'happyforms';
	}

	/**
	 * Whether Happyforms is active.
	 *
	 * @since 5.0.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return defined( 'HAPPYFORMS_VERSION' );
	}

	/**
	 * Render the Happyforms form HTML for the given form id.
	 *
	 * Happyforms registers two shortcodes for the same handler — the branded `[happyforms]`
	 * and a bare `[form]` (`core/classes/class-happyforms-core.php`). The branded one is used
	 * here: `form` is generic enough that another plugin may have claimed it.
	 *
	 * @since 5.0.0
	 *
	 * @param string               $form_id Raw Happyforms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the Happyforms shortcode used to embed the selected form.
		 *
		 * @since 5.0.0
		 *
		 * @param string $shortcode The Happyforms shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_happyforms_form_shortcode',
			sprintf( '[happyforms id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render Happyforms validation (error) preview markup for the Visual Builder.
	 *
	 * Mirrors the two places Happyforms reports a problem: the form-level notice list from
	 * `happyforms_the_message_notices()`, and the per-part notice
	 * `happyforms_the_part_error_message()` attaches inside `.happyforms-part__el`
	 * (`core/helpers/helper-form-templates.php`).
	 *
	 * @since 5.0.0
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="happyforms-message-notices"><div class="happyforms-message-notice error"><p><span>%1$s</span></p></div></div><div class="happyforms-part-error-notice"><p><span>%2$s</span></p></div>',
			esc_html__( 'There was an error trying to submit your form. Please try again.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render Happyforms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 5.0.0
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="happyforms-message-notices"><div class="happyforms-message-notice success"><p><span>%s</span></p></div></div>',
			esc_html__( 'Your form has been submitted successfully.', 'squad-modules-for-divi' )
		);
	}
}
