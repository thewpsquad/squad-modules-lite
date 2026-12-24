<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Styler module for weForms (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for weForms. Embeds the selected form via its shortcode and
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
 * Styler module class for weForms.
 *
 * @since 5.0.0
 */
class We_Forms extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/weforms/';
	}

	/**
	 * Root CSS classname applied to the weForms styler wrapper.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_weforms';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'weforms';
	}

	/**
	 * Whether weForms is active.
	 *
	 * @since 5.0.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return defined( 'WEFORMS_VERSION' );
	}

	/**
	 * Render the weForms form HTML for the given form id.
	 *
	 * There is one shortcode, `[weforms]` (`includes/class-frontend-form.php`), which resolves
	 * the form through `weforms()->form->get()` and refuses anything that is not a
	 * `wpuf_contact_form`.
	 *
	 * @since 5.0.0
	 *
	 * @param string               $form_id Raw weForms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the We_Forms shortcode used to embed the selected form.
		 *
		 * @since 5.0.0
		 *
		 * @param string $shortcode The We_Forms shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_weforms_form_shortcode',
			sprintf( '[weforms id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render weForms validation (error) preview markup for the Visual Builder.
	 *
	 * Mirrors the two places weForms reports a problem. Both are written by its frontend
	 * script rather than by PHP (`assets/wpuf/js/frontend-form.js`): the form-level
	 * `.wpuf-errors` appended into `li.wpuf-submit`, and the per-field `.wpuf-error-msg`
	 * inserted after the offending control.
	 *
	 * @since 5.0.0
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="wpuf-errors">%1$s</div><div class="wpuf-error-msg">%2$s</div>',
			esc_html__( 'There was an error trying to submit your form. Please try again.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render weForms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 5.0.0
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="wpuf-success">%s</div>',
			esc_html__( 'Your form has been submitted successfully.', 'squad-modules-for-divi' )
		);
	}
}
