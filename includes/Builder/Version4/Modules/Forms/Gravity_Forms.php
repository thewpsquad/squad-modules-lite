<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * GravityForms Form Styler Module
 *
 * This file contains the GravityForms class which extends the FormStyler
 * to provide custom styling options for Gravity Forms within the Divi Builder.
 *
 * @since   1.2.0
 * @since   3.2.0 Restructured the module to use the new structure.
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version4\Modules\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Builder\Version4\Abstracts\Module\Form_Styler;
use DiviSquad\Utils\Divi as DiviUtil;
use Throwable;

/**
 * GravityForms Form Styler Module Class
 *
 * This class extends the FormStyler to provide custom styling options
 * specifically for Gravity Forms within the Divi Builder interface.
 *
 * @since   1.2.0
 * @package DiviSquad
 */
class Gravity_Forms extends Form_Styler {

	/**
	 * Module initialization.
	 *
	 * Sets up the module name, slug, and other initial properties.
	 * Also initializes the selectors used throughout the module.
	 *
	 * @since  1.2.0
	 * @access public
	 *
	 * @return void
	 */
	public function init(): void {
		/**
		 * Fires before the Gravity Forms module is initialized.
		 *
		 * @since 3.2.0
		 *
		 * @param self $module The current module instance.
		 */
		do_action( 'divi_squad_before_module_gravity_forms_init', $this );

		$this->name      = esc_html__( 'Gravity Forms', 'squad-modules-for-divi' );
		$this->plural    = esc_html__( 'Gravity Forms', 'squad-modules-for-divi' );
		$this->icon_path = divi_squad()->get_icon_path( 'gravity-forms.svg' );

		$this->slug             = 'disq_form_styler_gravity_forms';
		$this->vb_support       = 'on';
		$this->main_css_element = "%%order_class%%.$this->slug";

		/**
		 * Filters the module icon path.
		 *
		 * @since 3.2.0
		 *
		 * @param string $icon_path The current icon path.
		 * @param self   $module    The current module instance.
		 */
		$this->icon_path = apply_filters( 'divi_squad_module_gravity_forms_icon_path', $this->icon_path, $this );

		$this->squad_utils = divi_squad()->d4_module_helper->connect( $this );

		// Get and filter CSS selectors.
		$selectors = $this->squad_get_css_selectors();

		/**
		 * Apply filter to CSS selectors for Gravity Forms styling.
		 *
		 * @since  3.2.0
		 *
		 * @param array<string, array<string, string>> $selectors The default array of CSS selectors from squad_get_css_selectors().
		 * @param self                                 $module    The GravityForms instance.
		 *
		 * @see    squad_get_css_selectors() For the structure of the default selectors array.
		 */
		$this->squad_css_selectors = apply_filters( 'divi_squad_module_gravity_forms_css_selectors', $selectors, $this );

		$this->squad_init_selectors();

		/**
		 * Fires after the Gravity Forms module has been initialized.
		 *
		 * @since 3.2.0
		 *
		 * @param self $module The current module instance.
		 */
		do_action( 'divi_squad_after_gravity_forms_init', $this );
	}

	/**
	 * Get settings modal toggles for the module.
	 *
	 * Defines the structure of settings toggles in the Divi Builder interface.
	 *
	 * @since  1.2.0
	 * @access public
	 *
	 * @return array<string, array<string, mixed>> An array of toggle settings.
	 */
	public function get_settings_modal_toggles(): array {
		$parent_toggles = parent::get_settings_modal_toggles();

		// Remove unnecessary toggles.
		$toggles_to_remove = array(
			'general'  => array( 'field_icons' ),
			'advanced' => array( 'field', 'field_elements', 'field_text', 'field_label_text', 'field_description_text', 'field_placeholder_text', 'form_button', 'form_button_text', 'message_error', 'message_error_text', 'message_success', 'message_success_text' ),
		);

		foreach ( $toggles_to_remove as $tab => $toggle_keys ) {
			foreach ( $toggle_keys as $key ) {
				unset( $parent_toggles[ $tab ]['toggles'][ $key ] );
			}
		}

		// Define new advanced toggles.
		$new_advanced_toggles = array(
			'wrapper'            => esc_html__( 'Form', 'squad-modules-for-divi' ),
			'form_title'         => esc_html__( 'Form Title', 'squad-modules-for-divi' ),
			'form_description'   => esc_html__( 'Form Description', 'squad-modules-for-divi' ),
			'form_elements'      => array(
				'title'             => esc_html__( 'Form Elements', 'squad-modules-for-divi' ),
				'tabbed_subtoggles' => true,
				'sub_toggles'       => array(
					'title'       => array( 'name' => esc_html__( 'Title', 'squad-modules-for-divi' ) ),
					'description' => array( 'name' => esc_html__( 'Description', 'squad-modules-for-divi' ) ),
				),
			),
			'field'              => esc_html__( 'Field', 'squad-modules-for-divi' ),
			'field_elements'     => array(
				'title'             => esc_html__( 'Field Elements', 'squad-modules-for-divi' ),
				'tabbed_subtoggles' => true,
				'sub_toggles'       => array(
					'label'       => array( 'name' => esc_html__( 'Label', 'squad-modules-for-divi' ) ),
					'sub_label'   => array( 'name' => esc_html__( 'Sub Label', 'squad-modules-for-divi' ) ),
					'input'       => array( 'name' => esc_html__( 'Input', 'squad-modules-for-divi' ) ),
					'description' => array( 'name' => esc_html__( 'Description', 'squad-modules-for-divi' ) ),
					'placeholder' => array( 'name' => esc_html__( 'Placeholder', 'squad-modules-for-divi' ) ),
				),
			),
			'image_choice'       => esc_html__( 'Checkbox and Radio', 'squad-modules-for-divi' ),
			'special_fields'     => array(
				'title'             => esc_html__( 'Special Fields', 'squad-modules-for-divi' ),
				'tabbed_subtoggles' => true,
				'sub_toggles'       => array(
					'section' => array( 'name' => esc_html__( 'Section', 'squad-modules-for-divi' ) ),
					'list'    => array( 'name' => esc_html__( 'List', 'squad-modules-for-divi' ) ),
					'consent' => array( 'name' => esc_html__( 'Consent', 'squad-modules-for-divi' ) ),
				),
			),
			'required_fields'    => array(
				'title'             => esc_html__( 'Required Fields', 'squad-modules-for-divi' ),
				'tabbed_subtoggles' => true,
				'sub_toggles'       => array(
					'wrapper' => array( 'name' => esc_html__( 'Form', 'squad-modules-for-divi' ) ),
					'text'    => array( 'name' => esc_html__( 'Text', 'squad-modules-for-divi' ) ),
					'input'   => array( 'name' => esc_html__( 'Input', 'squad-modules-for-divi' ) ),
					'error'   => array( 'name' => esc_html__( 'Error', 'squad-modules-for-divi' ) ),
				),
			),
			'page_steps_text'    => esc_html__( 'Page Steps Text', 'squad-modules-for-divi' ),
			'progress_bar'       => esc_html__( 'Progress Bar', 'squad-modules-for-divi' ),
			'form_button'        => esc_html__( 'Submit Button', 'squad-modules-for-divi' ),
			'form_button_text'   => esc_html__( 'Submit Button Text', 'squad-modules-for-divi' ),
			'form_buttons'       => array(
				'title'             => esc_html__( 'Form Buttons', 'squad-modules-for-divi' ),
				'tabbed_subtoggles' => true,
				'sub_toggles'       => array(
					'next'        => array( 'name' => esc_html__( 'Next', 'squad-modules-for-divi' ) ),
					'previous'    => array( 'name' => esc_html__( 'Previous', 'squad-modules-for-divi' ) ),
					'save'        => array( 'name' => esc_html__( 'Save', 'squad-modules-for-divi' ) ),
					'file_upload' => array( 'name' => esc_html__( 'File Upload', 'squad-modules-for-divi' ) ),
				),
			),
			'message_validation' => esc_html__( 'Validation Message', 'squad-modules-for-divi' ),
			'message_success'    => esc_html__( 'Success Message', 'squad-modules-for-divi' ),
			'message_error'      => esc_html__( 'Error Message', 'squad-modules-for-divi' ),
			'messages'           => array(
				'title'             => esc_html__( 'Messages', 'squad-modules-for-divi' ),
				'tabbed_subtoggles' => true,
				'sub_toggles'       => array(
					'validation' => array( 'name' => esc_html__( 'Validation', 'squad-modules-for-divi' ) ),
					'field'      => array( 'name' => esc_html__( 'Field Validation', 'squad-modules-for-divi' ) ),
					'success'    => array( 'name' => esc_html__( 'Success', 'squad-modules-for-divi' ) ),
					'error'      => array( 'name' => esc_html__( 'Error', 'squad-modules-for-divi' ) ),
				),
			),
		);

		/**
		 * Filters the advanced toggles for the Gravity Forms module.
		 *
		 * @since 3.2.0
		 *
		 * @param array $new_advanced_toggles The new advanced toggles.
		 * @param self  $module               The GravityForms instance.
		 */
		$new_advanced_toggles = apply_filters( 'divi_squad_module_gravity_forms_advanced_toggles', $new_advanced_toggles, $this );

		// Merge new toggles with existing advanced toggles.
		$advanced_toggles = array_merge_recursive( $new_advanced_toggles, array_slice( $parent_toggles['advanced']['toggles'], 1 ) );

		return array(
			'general'  => array(
				'toggles' => array(
					'forms' => esc_html__( 'Forms Options', 'squad-modules-for-divi' ),
				),
			),
			'advanced' => array(
				'toggles' => $advanced_toggles,
			),
		);
	}

	/**
	 * Get advanced fields configuration for the module.
	 *
	 * Defines the advanced field configurations for the module.
	 *
	 * @since  1.2.0
	 * @access public
	 *
	 * @return array<string, array<string, array<string, array<string, mixed>>>> An array of advanced field configurations.
	 */
	public function get_advanced_fields_config(): array {
		$advanced_fields = parent::get_advanced_fields_config();

		// Add font configurations.
		$advanced_fields['fonts'] = $this->squad_get_font_fields();

		// Add border configurations.
		$advanced_fields['borders'] = $this->squad_get_border_fields();

		// Add box shadow configurations.
		$advanced_fields['box_shadow'] = $this->squad_get_box_shadow_fields();

		/**
		 * Filters the advanced fields configuration for the Gravity Forms module.
		 *
		 * @since 3.2.0
		 *
		 * @param array $advanced_fields The advanced fields configuration.
		 * @param self  $module          The GravityForms instance.
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_advanced_fields', $advanced_fields, $this );
	}

	/**
	 * Render module output.
	 *
	 * @since  1.2.0
	 * @access public
	 *
	 * @param array<string, mixed> $attrs       List of unprocessed attributes.
	 * @param string               $content     Content being processed.
	 * @param string               $render_slug Slug of module that is used for rendering output.
	 *
	 * @return string The HTML output of the module.
	 */
	public function render( $attrs, $content, $render_slug ): string {
		try {
			/**
			 * Fires before the Gravity Forms module is rendered.
			 *
			 * @since 3.2.0
			 *
			 * @param array $attrs  The attributes array.
			 * @param self  $module The Gravity Forms instance.
			 */
			do_action( 'divi_squad_before_module_gravity_forms_render', $attrs, $this );

			// Check if Gravity Forms is installed.
			if ( ! function_exists( 'gravity_form' ) ) {
				$message = esc_html__( 'Gravity Forms is not installed or activated. Please install and activate Gravity Forms to use this module.', 'squad-modules-for-divi' );

				/**
				 * Filter the message displayed when Gravity Forms is not installed.
				 *
				 * @since 3.2.0
				 *
				 * @param string $message The default message.
				 * @param array  $attrs   The attributes array.
				 */
				$message = apply_filters( 'divi_squad_module_gravity_forms_not_activated_message', $message, $attrs );

				return $this->render_notice( $message, 'error' );
			}

			// Generate form HTML..
			$form_html = static::squad_form_styler__get_form_html( $attrs );

			// If no form HTML, return empty string.
			if ( '' === $form_html ) {

				// If no form is selected in Visual Builder, return notice.
				if ( DiviUtil::is_fb_enabled() ) {
					$message = esc_html__( 'Please select a form to display.', 'squad-modules-for-divi' );

					/**
					 * Filters the message shown when no form is selected.
					 *
					 * @since 3.2.0
					 *
					 * @param string $message The default message.
					 * @param array  $attrs   The module attributes.
					 */
					$message = apply_filters( 'divi_squad_module_gravity_forms_no_form_message_vb', $message, $attrs );

					return $this->render_notice( $message, 'warning' );
				}

				// If no form is selected in the frontend, return empty string.
				if ( is_user_logged_in() ) {
					$message = esc_html__( 'No form selected from the Gravity Forms settings.', 'squad-modules-for-divi' );

					/**
					 * Filters the message shown when no form is selected.
					 *
					 * @since 3.2.0
					 *
					 * @param string $message The default message.
					 * @param array  $attrs   The module attributes.
					 */
					$message = apply_filters( 'divi_squad_module_gravity_forms_no_form_message_frontend', $message, $attrs );

					return $this->render_notice( $message, 'warning' );
				}

				/**
				 * Filters the empty form HTML output.
				 *
				 * @since 3.2.0
				 *
				 * @param string $form_html The default empty form HTML.
				 * @param array  $attrs     The module attributes.
				 * @param self   $module    The current module instance.
				 */
				return apply_filters( 'divi_squad_module_gravity_forms_empty_form_html', '', $attrs, $this );
			}

			// Generate styles.
			$this->squad_generate_all_styles( $attrs );

			/**
			 * Filters the Gravity Forms form HTML output.
			 *
			 * @since 3.2.0
			 *
			 * @param string $form_html The form HTML output.
			 * @param array  $attrs     The module attributes.
			 * @param self   $module    The GravityForms instance.
			 */
			return apply_filters( 'divi_squad_module_gravity_forms_form_html', $form_html, $attrs, $this );
		} catch ( Throwable $e ) {
			$this->log_error(
				$e,
				array(
					'attrs'       => $attrs,
					'render_slug' => $render_slug,
					'module'      => 'GravityForms',
					'method'      => 'render',
					'message'     => 'Error occurred while rendering Gravity Forms module',
				)
			);

			return $this->render_error_message();
		}
	}

	/**
	 * Get CSS selectors for the Gravity Forms module.
	 *
	 * This method defines and returns an array of CSS selectors used throughout the module
	 * for styling various elements of Gravity Forms. The selectors are organized into
	 * categories such as form, typography, fields, messages, etc.
	 *
	 * Every selector is anchored on `.gform_wrapper` alone, deliberately, and must stay
	 * that way. Gravity Forms puts a different set of theme classes on that wrapper for
	 * each of its three form themes — see GFFormDisplay::get_form_theme_slug() and
	 * includes/form-display/block-styles/views/class-form-view.php:
	 *
	 *   orbital        gform_wrapper gform-theme gform-theme--foundation
	 *                  gform-theme--framework gform-theme--orbital
	 *   gravity-theme  gform_wrapper gravity-theme gform-theme--no-framework
	 *   legacy         gform_wrapper gform_legacy_markup_wrapper gform-theme--no-framework
	 *
	 * These selectors used to require `.gform-theme.gform-theme--framework`, which only
	 * the orbital theme carries. On the other two every design control in this module
	 * silently did nothing — not the button colour, not typography, not spacing — and
	 * `gravity-theme` is the `default` branch in that switch, so it covers any form
	 * whose theme was never chosen explicitly. Users were left writing `!important`
	 * overrides by hand to style a form the module was supposed to style for them.
	 *
	 * Specificity is still ample without those classes: the module prefix contributes
	 * the wrapper, order and module classes, which outweighs Gravity Forms' own rules.
	 *
	 * @since  3.2.0
	 * @since  4.6.2 Anchored on `.gform_wrapper` so all three form themes are styled.
	 * @access protected
	 *
	 * @return array<string, array<string, string>> An associative array of CSS selectors.
	 */
	protected function squad_get_css_selectors(): array {
		$css_selectors = array(
			'form'            => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper",
				'form'    => "$this->main_css_element div .gform_wrapper form",

				/*
				 * The field grid owns the space between fields. Gravity Forms sets it with
				 * `row-gap`/`column-gap` driven by --gf-form-gap-y (40px by default), so a
				 * margin on the individual fields cannot move it — which is why users had
				 * to write `.gform_fields { row-gap: … !important }` by hand.
				 */
				'fields'  => "$this->main_css_element div .gform_wrapper .gform_fields",

				/*
				 * Both class names are emitted: `gform_footer` on every theme and the
				 * hyphenated `gform-footer` from the 2.7+ theme framework. Matching both
				 * keeps the control working across all three form themes.
				 */
				'footer'  => "$this->main_css_element div .gform_wrapper .gform_footer, "
					. "$this->main_css_element div .gform_wrapper .gform-footer",
			),
			'typography'      => array(
				'title'        => "$this->main_css_element div .gform_wrapper .gform_title",
				'description'  => "$this->main_css_element div .gform_wrapper .gform_description",
				'labels'       => array(
					"$this->main_css_element div .gform_wrapper label.gfield_label",
					"$this->main_css_element div .gform_wrapper legend.gfield_label",
					"$this->main_css_element div .gform_wrapper .gform-field-label",
				),
				'sub_labels'   => "$this->main_css_element div .gform_wrapper .gform-field-label--type-sub, "
					. "$this->main_css_element div .gform_wrapper .gform-field-label--type-sub-large",
				'placeholders' => array(
					'normal' => array(
						"$this->main_css_element div .gform_wrapper input::placeholder",
						"$this->main_css_element div .gform_wrapper select::placeholder",
						"$this->main_css_element div .gform_wrapper textarea::placeholder",
					),
					'hover'  => array(
						"$this->main_css_element div .gform_wrapper input:hover::placeholder",
						"$this->main_css_element div .gform_wrapper select:hover::placeholder",
						"$this->main_css_element div .gform_wrapper textarea:hover::placeholder",
					),
				),
			),
			'fields'          => array(

				/*
				 * Match the way Gravity Forms classifies its controls rather than an
				 * allowlist of input types: everything that is not a choice, not a
				 * button/hidden state and not the phone-country search box. New field
				 * types (date, time, color, …) are covered automatically, and the phone
				 * country selector button is included so a compound phone field styles
				 * as one control.
				 */
				'all'      => array(
					"$this->main_css_element div .gform_wrapper input:not([type=\"radio\"]):not([type=\"checkbox\"]):not([type=\"submit\"]):not([type=\"button\"]):not([type=\"hidden\"]):not(.gform-phone__search)",
					"$this->main_css_element div .gform_wrapper textarea",
					"$this->main_css_element div .gform_wrapper select",
					"$this->main_css_element div .gform_wrapper button.gform-phone__country-selector",
					"$this->main_css_element div .gform_wrapper .gform-phone__dial-code",
					"$this->main_css_element div .gform_wrapper .chosen-container-multi .chosen-choices li.search-field input[type=\"text\"]",
					"$this->main_css_element div .gform_wrapper .chosen-container-single .chosen-search input[type=\"text\"]",
					"$this->main_css_element div .gform_wrapper .chosen-rtl .chosen-search input[type=\"text\"]",
					"$this->main_css_element div .gform_wrapper div.form_saved_message div.form_saved_message_emailform form input[type=\"email\"]",
				),
				'input'    => "$this->main_css_element div .gform_wrapper input",
				'select'   => "$this->main_css_element div .gform_wrapper select",
				'textarea' => "$this->main_css_element div .gform_wrapper textarea",
			),
			'complex_fields'  => array(
				'name'       => "$this->main_css_element div .gform_wrapper .ginput_complex",
				'name_first' => "$this->main_css_element div .gform_wrapper .name_first",
				'name_last'  => "$this->main_css_element div .gform_wrapper .name_last",
				'address'    => "$this->main_css_element div .gform_wrapper .ginput_complex.ginput_container_address",
			),
			'submit_button'   => array(
				'all' => "$this->main_css_element div .gform_wrapper .gform_button.button",
			),
			'form_buttons'    => array(
				'next'          => array(
					"$this->main_css_element div .gform_wrapper input[type=\"button\"].gform_next_button",
					"$this->main_css_element div .gform_wrapper button[type=\"button\"].gform_next_button",
				),
				'previous'      => array(
					"$this->main_css_element div .gform_wrapper input[type=\"button\"].gform_previous_button",
					"$this->main_css_element div .gform_wrapper button[type=\"button\"].gform_previous_button",
				),
				'save'          => "$this->main_css_element div .gform_wrapper button.gform_save_link",
				'file_upload'   => "$this->main_css_element div .gform_wrapper input[type=\"file\"]::file-selector-button",
				'file_upload_hover' => "$this->main_css_element div .gform_wrapper input[type=\"file\"]:hover::file-selector-button",
				'file_upload_focus' => "$this->main_css_element div .gform_wrapper input[type=\"file\"]:focus::file-selector-button",
			),
			'messages'        => array(
				'validation'       => "$this->main_css_element div .gform_wrapper .gform_validation_errors",
				'error'            => array(
					"$this->main_css_element div .gform_wrapper .gfield_error .gfield_label",
					"$this->main_css_element div .gform_wrapper .gfield_error .gfield_repeater_cell label",
				),
				'field_validation' => "$this->main_css_element div .gform_wrapper .gfield_validation_message, "
					. "$this->main_css_element div .gform_wrapper .gfield_description.validation_message",
				'success'          => "$this->main_css_element div .gform_confirmation_wrapper",
			),
			'required_field'  => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper .gfield.gfield_contains_required",
				'text'    => "$this->main_css_element div .gform_wrapper .gfield_required.gfield_required_text",
				'input'   => "$this->main_css_element div .gform_wrapper .gfield_contains_required input, "
					. "$this->main_css_element div .gform_wrapper .gfield_contains_required select, "
					. "$this->main_css_element div .gform_wrapper .gfield_contains_required textarea",
				'error'   => "$this->main_css_element div .gform_wrapper .gfield_contains_required.gfield_error",
			),
			'description'     => array(

				/*
				 * Exclude the field-level validation message: Gravity Forms renders it as
				 * `gfield_description validation_message gfield_validation_message`
				 * (class-gf-field.php get_field_content), so a bare `.gfield_description`
				 * would paint Description styling onto error text.
				 */
				'field'   => "$this->main_css_element div .gform_wrapper .gfield_description:not(.gfield_validation_message):not(.validation_message)",
				'section' => "$this->main_css_element div .gform_wrapper .gsection_description",
			),
			'sections'        => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper .gsection",
				'title'   => "$this->main_css_element div .gform_wrapper .gsection_title",
			),
			'list_fields'     => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper .gfield_list",
				'header'  => "$this->main_css_element div .gform_wrapper table.gfield_list thead th",
				'cell'    => "$this->main_css_element div .gform_wrapper table.gfield_list tbody td",
			),
			'complex_buttons' => array(
				'add'    => "$this->main_css_element div .gform_wrapper .add_list_item",
				'delete' => "$this->main_css_element div .gform_wrapper .delete_list_item",
			),
			'consent_field'   => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper .gfield_consent_description",
			),

			/*
			 * Kept in step with the Divi 5 module's `checkboxRadio` group selector, which is
			 * the same set written the Block API's way. The inputs are matched at `.gfield`
			 * rather than through each choice container: Gravity Forms puts consent and
			 * image-choice controls in containers of their own, and the broad form catches
			 * every one of them. Labels stay specific, because only a choice's label sits
			 * directly after its input — a field's own label is a `<legend>`.
			 */
			'radio_checkbox'  => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper .gfield_checkbox, $this->main_css_element div .gform_wrapper .gfield_radio",
				'item'    => "$this->main_css_element div .gform_wrapper .gchoice",
				'input'   => array(
					'radio'            => "$this->main_css_element div .gform_wrapper .gfield input[type=\"radio\"]",
					'checkbox'         => "$this->main_css_element div .gform_wrapper .gfield input[type=\"checkbox\"]",
					'radio_checked'    => "$this->main_css_element div .gform_wrapper .gfield input[type=\"radio\"]:checked",
					'checkbox_checked' => "$this->main_css_element div .gform_wrapper .gfield input[type=\"checkbox\"]:checked",
				),
				'label'   => array(
					'radio'            => "$this->main_css_element div .gform_wrapper .gfield_radio .gchoice > input[type=\"radio\"] + label",
					'checkbox'         => "$this->main_css_element div .gform_wrapper .gfield_checkbox .gchoice > input[type=\"checkbox\"] + label, "
						. "$this->main_css_element div .gform_wrapper .ginput_container_consent input[type=\"checkbox\"] + .gfield_consent_label",
					'radio_checked'    => "$this->main_css_element div .gform_wrapper .gfield_radio .gchoice > input[type=\"radio\"]:checked + label",
					'checkbox_checked' => "$this->main_css_element div .gform_wrapper .gfield_checkbox .gchoice > input[type=\"checkbox\"]:checked + label, "
						. "$this->main_css_element div .gform_wrapper .ginput_container_consent input[type=\"checkbox\"]:checked + .gfield_consent_label",
				),
			),
			'image_choice'    => array(
				'wrapper' => "$this->main_css_element div .gform_wrapper .gfield--type-image_choice .gfield-choice-image-wrapper",
				'image'   => "$this->main_css_element div .gform_wrapper .gfield--type-image_choice .gfield-choice-image",
			),
			'page_steps'      => array(
				'wrapper'     => "$this->main_css_element div .gform_wrapper .gf_page_steps",
				'step'        => "$this->main_css_element div .gform_wrapper .gf_step",
				'active_step' => "$this->main_css_element div .gform_wrapper .gf_step_active",
				'step_number' => "$this->main_css_element div .gform_wrapper .gf_step_number",
				'step_label'  => "$this->main_css_element div .gform_wrapper .gf_step_label",
			),
			'progress_bar'    => array(
				'wrapper'    => "$this->main_css_element div .gform_wrapper .gf_progressbar_wrapper",
				'bar'        => "$this->main_css_element div .gform_wrapper .gf_progressbar",
				'percentage' => "$this->main_css_element div .gform_wrapper .gf_progressbar_percentage",
				'text'       => "$this->main_css_element div .gform_wrapper .gf_progressbar_percentage span",
			),
		);

		/**
		 * Filter the CSS selectors used for styling various elements of Gravity Forms.
		 *
		 * @since 3.2.0
		 *
		 * @param array  $css_selectors The CSS selectors array
		 * @param string $slug          The module slug
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_css_selectors', $css_selectors, $this->slug );
	}

	/**
	 * Initialize selectors for the form styler.
	 *
	 * Sets up the CSS selectors used for various form elements.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return void
	 */
	protected function squad_init_selectors(): void {
		$this->form_selector            = $this->squad_get_css_selector_string( 'form.wrapper' );
		$this->field_selector           = $this->squad_get_css_selector_string( 'fields.all' );
		$this->fields_wrapper_selector  = $this->squad_get_css_selector_string( 'form.fields' );
		$this->form_footer_selector     = $this->squad_get_css_selector_string( 'form.footer' );
		$this->select_field_selector    = $this->squad_get_css_selector_string( 'fields.select' );
		$this->submit_button_selector   = $this->squad_get_css_selector_string( 'submit_button.all' );
		$this->error_message_selector   = $this->squad_get_css_selector_string( 'messages.error' );
		$this->success_message_selector = $this->squad_get_css_selector_string( 'messages.success' );

		/**
		 * Fires after form selectors are initialized.
		 *
		 * @since 3.2.0
		 *
		 * @param self $module The GravityForms instance.
		 */
		do_action( 'divi_squad_module_gravity_forms_after_init_selectors', $this );
	}

	/**
	 * Get general fields for the module.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> Array of general fields.
	 */
	protected function squad_get_general_fields(): array {
		return array(
			'form_id'                  => divi_squad()->d4_module_helper->add_select_box_field(
				esc_html__( 'Form', 'squad-modules-for-divi' ),
				array(
					'description'      => esc_html__( 'Choose the Gravity Form to display.', 'squad-modules-for-divi' ),
					'options'          => divi_squad()->forms_element->get_forms_by( 'gravity_forms' ),
					'computed_affects' => array( '__forms' ),
					'tab_slug'         => 'general',
					'toggle_slug'      => 'forms',
				)
			),
			'form_title__enable'       => $this->squad_get_enable_form_field( 'title' ),
			'form_description__enable' => $this->squad_get_enable_form_field( 'description' ),
			'form_with_ajax__enable'   => divi_squad()->d4_module_helper->add_yes_no_field(
				esc_html__( 'Use AJAX On Submit', 'squad-modules-for-divi' ),
				array(
					'description'      => esc_html__( 'Enable AJAX submission for the form.', 'squad-modules-for-divi' ),
					'default_on_front' => 'off',
					'computed_affects' => array( '__forms' ),
					'tab_slug'         => 'general',
					'toggle_slug'      => 'forms',
				)
			),
			'form_messages__enable'    => divi_squad()->d4_module_helper->add_yes_no_field(
				esc_html__( 'Show Error & Success Messages', 'squad-modules-for-divi' ),
				array(
					'description'      => esc_html__( 'Display error and success messages in the Visual Builder.', 'squad-modules-for-divi' ),
					'default_on_front' => 'off',
					'tab_slug'         => 'general',
					'toggle_slug'      => 'forms',
				)
			),
			'__forms'                  => array(
				'type'                => 'computed',
				'computed_callback'   => array( static::class, 'squad_form_styler__get_form_html' ),
				'computed_depends_on' => array( 'form_id', 'form_title__enable', 'form_description__enable', 'form_with_ajax__enable' ),
			),
		);
	}

	/**
	 * Get removable fields for the module.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<int, string>
	 */
	protected function squad_get_removable_fields(): array {
		return array(
			'form_button_text',
			'form_button_icon_type',
			'form_button_icon',
			'form_button_icon_color',
			'form_button_image',
			'form_button_icon_size',
			'form_button_image_width',
			'form_button_image_height',
			'form_button_icon_gap',
			'form_button_icon_placement',
			'form_button_icon_margin',
			'form_button_icon_on_hover',
			'form_button_icon_hover_move_icon',
			'form_button_hover_animation__enable',
			'form_button_hover_animation_type',
			'form_button_custom_width',
			'form_button_width',
			'form_button_elements_alignment',
		);
	}

	/**
	 * Get design fields for the module.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> Array of design fields.
	 */
	protected function squad_get_design_fields(): array {
		$parent_fields             = parent::squad_get_design_fields();
		$form_title_fields         = $this->squad_get_form_title_fields();
		$form_description_fields   = $this->squad_get_form_description_fields();
		$validation_message_fields = $this->squad_get_validation_message_fields();
		$field_validation_fields   = $this->squad_get_field_validation_message_fields();
		$form_buttons_fields       = $this->squad_get_form_buttons_design_fields();

		return array_merge_recursive(
			$parent_fields,
			$form_title_fields,
			$form_description_fields,
			$validation_message_fields,
			$field_validation_fields,
			$form_buttons_fields
		);
	}

	/**
	 * Get advanced fields for the module.
	 *
	 * @since  1.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> Array of advanced fields.
	 */
	protected function squad_get_additional_design_fields(): array {
		$fields = parent::squad_get_additional_design_fields();

		/*
		 * The colour of a label beside a checked choice.
		 *
		 * Declared here rather than in the base because this is the only styler with a selector
		 * for the checked state — see `squad_get_css_selector_string( 'radio_checkbox.label.*' )`
		 * below. In the base it appeared in all eleven panels and did nothing in ten of them.
		 */
		$fields['form_ch_rad_checked_color'] = divi_squad()->d4_module_helper->add_color_field(
			esc_html__( 'Checkbox & Radio Checked Color', 'squad-modules-for-divi' ),
			array(
				'description' => esc_html__( 'Here you can define a custom color for the label of the selected checkbox or radio option.', 'squad-modules-for-divi' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'field',
			)
		);

		// Re-home the parent's checkbox & radio color/size fields under the
		// dedicated "Checkbox and Radio" design toggle instead of the shared field toggle.
		foreach ( array( 'form_ch_rad_color', 'form_ch_rad_size', 'form_ch_rad_checked_color' ) as $field_key ) {
			if ( isset( $fields[ $field_key ] ) && is_array( $fields[ $field_key ] ) ) {
				$fields[ $field_key ]['toggle_slug'] = 'image_choice';
			}
		}

		$fields['fields_wrapper_column_gap'] = divi_squad()->d4_module_helper->add_range_field(
			esc_html__( 'Column Gaps', 'squad-modules-for-divi' ),
			array(
				'default'     => '',
				'description' => esc_html__( 'Set the column gaps of the fields grid.', 'squad-modules-for-divi' ),
				'max'         => 100,
				'min'         => 0,
				'step'        => 1,
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'fields_wrapper',
			)
		);

		$fields['fields_wrapper_row_gap'] = divi_squad()->d4_module_helper->add_range_field(
			esc_html__( 'Row Gaps', 'squad-modules-for-divi' ),
			array(
				'default'     => '',
				'description' => esc_html__( 'Set the row gaps of the fields grid.', 'squad-modules-for-divi' ),
				'max'         => 100,
				'min'         => 0,
				'step'        => 1,
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'fields_wrapper',
			)
		);

		$fields['wrapper_footer_margin_start'] = divi_squad()->d4_module_helper->add_range_field(
			esc_html__( 'Margin Block Start', 'squad-modules-for-divi' ),
			array(
				'default'     => '',
				'description' => esc_html__( 'Set the margin block start of the form footer.', 'squad-modules-for-divi' ),
				'max'         => 100,
				'min'         => 0,
				'step'        => 1,
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'form_footer',
			)
		);

		$fields['wrapper_footer_margin_end'] = divi_squad()->d4_module_helper->add_range_field(
			esc_html__( 'Margin Block End', 'squad-modules-for-divi' ),
			array(
				'default'     => '',
				'description' => esc_html__( 'Set the margin block end of the form footer.', 'squad-modules-for-divi' ),
				'max'         => 100,
				'min'         => 0,
				'step'        => 1,
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'form_footer',
			)
		);

		/**
		 * Filters the checkbox and radio fields for the Gravity Forms module.
		 *
		 * @since 3.2.0
		 *
		 * @param array $fields The default checkbox and radio fields.
		 * @param self  $module The current module instance.
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_checkbox_radio_fields', $fields, $this );
	}

	/**
	 * Get form title fields for the module.
	 *
	 * Defines the fields related to the form title styling.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> An array of form title field definitions.
	 */
	protected function squad_get_form_title_fields(): array {
		$background_fields     = $this->squad_add_background_field(
			esc_html__( 'Title Background', 'squad-modules-for-divi' ),
			'form_title_background',
			'form_title'
		);
		$margin_padding_fields = $this->squad_get_margin_padding_fields(
			'form_title',
			esc_html__( 'Title', 'squad-modules-for-divi' )
		);

		return array_merge_recursive( $background_fields, $margin_padding_fields );
	}

	/**
	 * Get form description fields for the module.
	 *
	 * Defines the fields related to the form description styling.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> An array of form description field definitions.
	 */
	protected function squad_get_form_description_fields(): array {
		$background_fields     = $this->squad_add_background_field(
			esc_html__( 'Description Background', 'squad-modules-for-divi' ),
			'form_description_background',
			'form_description'
		);
		$margin_padding_fields = $this->squad_get_margin_padding_fields(
			'form_description',
			esc_html__( 'Description', 'squad-modules-for-divi' )
		);

		return array_merge_recursive( $background_fields, $margin_padding_fields );
	}

	/**
	 * Get validation message fields for the module.
	 *
	 * Defines the fields related to the validation message styling.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> An array of validation message field definitions.
	 */
	protected function squad_get_validation_message_fields(): array {
		$background_fields     = $this->squad_add_background_field(
			esc_html__( 'Validation Message Background', 'squad-modules-for-divi' ),
			'message_validation_background',
			'message_validation'
		);
		$margin_padding_fields = $this->squad_get_margin_padding_fields(
			'message_validation',
			esc_html__( 'Validation Message', 'squad-modules-for-divi' )
		);

		return array_merge_recursive( $background_fields, $margin_padding_fields );
	}

	/**
	 * Get field validation message design fields for the module.
	 *
	 * Defines background and margin/padding styling for the per-field validation
	 * message, which Gravity Forms renders separately from the form-level summary.
	 *
	 * @since  4.6.2
	 * @access protected
	 *
	 * @return array<string, mixed> An array of field validation message design field definitions.
	 */
	protected function squad_get_field_validation_message_fields(): array {
		$background_fields     = $this->squad_add_background_field(
			esc_html__( 'Field Validation Message Background', 'squad-modules-for-divi' ),
			'field_validation_message_background',
			'messages'
		);
		$margin_padding_fields = $this->squad_get_margin_padding_fields(
			'field_validation_message',
			esc_html__( 'Field Validation Message', 'squad-modules-for-divi' )
		);

		foreach ( $margin_padding_fields as &$margin_padding_field ) {
			if ( is_array( $margin_padding_field ) ) {
				$margin_padding_field['toggle_slug'] = 'messages';
				$margin_padding_field['sub_toggle']  = 'field';
			}
		}
		unset( $margin_padding_field );

		return array_merge_recursive( $background_fields, $margin_padding_fields );
	}

	/**
	 * Get form buttons design fields for the module.
	 *
	 * Defines background and margin/padding styling for the next, previous,
	 * save & continue and file-upload buttons used by multi-page, save-enabled
	 * and file-upload forms.
	 *
	 * @since  4.6.2
	 * @access protected
	 *
	 * @return array<string, mixed> An array of form buttons design field definitions.
	 */
	protected function squad_get_form_buttons_design_fields(): array {
		$fields = array();

		foreach (
			array(
				'next'        => array( 'next', 'Next Button' ),
				'previous'    => array( 'previous', 'Previous Button' ),
				'save'        => array( 'save', 'Save & Continue Button' ),
				'file_upload' => array( 'file_upload', 'File Upload Button' ),
			) as $sub_toggle => $config
		) {
			// translators: %s is the human-readable name of the form button (Next, Previous, Save & Continue, File Upload).
			$background_field_label = sprintf( esc_html__( '%s Background', 'squad-modules-for-divi' ), $config[1] );
			$background_fields      = $this->squad_add_background_field(
				$background_field_label,
				"{$config[0]}_button_background",
				'form_buttons'
			);
			$margin_padding_fields  = $this->squad_get_margin_padding_fields(
				"{$config[0]}_button",
				$config[1]
			);

			// Re-home the fields under the `form_buttons` tabbed toggle and the button's sub-tab.
			foreach ( $background_fields as &$background_field ) {
				if ( is_array( $background_field ) ) {
					$background_field['toggle_slug'] = 'form_buttons';
					$background_field['sub_toggle']  = $sub_toggle;
				}
			}
			unset( $background_field );

			foreach ( $margin_padding_fields as &$margin_padding_field ) {
				if ( is_array( $margin_padding_field ) ) {
					$margin_padding_field['toggle_slug'] = 'form_buttons';
					$margin_padding_field['sub_toggle']  = $sub_toggle;
				}
			}
			unset( $margin_padding_field );

			$fields = array_merge_recursive( $fields, $background_fields, $margin_padding_fields );
		}

		$image_choice_background = $this->squad_add_background_field(
			esc_html__( 'Checkbox and Radio Background', 'squad-modules-for-divi' ),
			'image_choice_background',
			'image_choice'
		);
		$image_choice_spacing    = $this->squad_get_margin_padding_fields(
			'image_choice',
			esc_html__( 'Checkbox and Radio', 'squad-modules-for-divi' )
		);

		// Progress bar (multi-page forms): track + percentage fill backgrounds, text, wrapper spacing.
		$progress_bar_background = $this->squad_add_background_field(
			esc_html__( 'Progress Bar Track Background', 'squad-modules-for-divi' ),
			'progress_bar_background',
			'progress_bar'
		);
		$progress_bar_percentage = $this->squad_add_background_field(
			esc_html__( 'Progress Bar Fill Background', 'squad-modules-for-divi' ),
			'progress_bar_percentage_background',
			'progress_bar'
		);
		$progress_bar_text       = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'Progress Bar Text', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main'  => $this->squad_get_css_selector_string( 'progress_bar.text' ),
				),
				'font_size'   => array( 'default' => '13px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'progress_bar',
			)
		);
		$progress_bar_spacing    = $this->squad_get_margin_padding_fields(
			'progress_bar',
			esc_html__( 'Progress Bar', 'squad-modules-for-divi' )
		);

		// Page steps (multi-page forms): wrapper spacing.
		$page_steps_spacing = $this->squad_get_margin_padding_fields(
			'page_steps_wrapper',
			esc_html__( 'Page Steps', 'squad-modules-for-divi' )
		);
		foreach ( $page_steps_spacing as &$page_steps_field ) {
			if ( is_array( $page_steps_field ) ) {
				$page_steps_field['toggle_slug'] = 'page_steps_text';
			}
		}
		unset( $page_steps_field );

		// Consent field: description box background + wrapper spacing under the special_fields consent sub-tab.
		$consent_background = $this->squad_add_background_field(
			esc_html__( 'Consent Description Background', 'squad-modules-for-divi' ),
			'consent_field_background',
			'special_fields'
		);
		foreach ( $consent_background as &$consent_bg_field ) {
			if ( is_array( $consent_bg_field ) ) {
				$consent_bg_field['sub_toggle'] = 'consent';
			}
		}
		unset( $consent_bg_field );
		$consent_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'Consent Description Text', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main'  => $this->squad_get_css_selector_string( 'consent_field.wrapper' ),
				),
				'font_size'   => array( 'default' => '13px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'special_fields',
				'sub_toggle'  => 'consent',
			)
		);
		$consent_spacing = $this->squad_get_margin_padding_fields(
			'consent_field',
			esc_html__( 'Consent Description', 'squad-modules-for-divi' )
		);
		foreach ( $consent_spacing as &$consent_sp_field ) {
			if ( is_array( $consent_sp_field ) ) {
				$consent_sp_field['toggle_slug'] = 'special_fields';
				$consent_sp_field['sub_toggle']  = 'consent';
			}
		}
		unset( $consent_sp_field );

		/*
		 * Section breaks, list fields and the list's add/delete buttons.
		 *
		 * The selectors for all three have been in the map since 3.2.0, and the Visual
		 * Builder had generators reading `sections_wrapper_font_size`, `list_fields_*` and
		 * `complex_buttons_*` — names no field ever defined, so the generated CSS was
		 * always empty. Divi 5 styles all three through its own groups; these are the
		 * Divi 4 fields that make the same styling reachable, defined the way the rest of
		 * this module defines styling rather than through the ad-hoc names.
		 */
		$field_sub_label_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'Field Sub Label', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'typography.sub_labels' ),
				),
				'font_size'   => array( 'default' => '13px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'field_label_text',
			)
		);

		// The asterisk Gravity Forms puts beside a required field's label. Divi 5 styles it
		// through its `requiredMarker` group; this is the Divi 4 half.
		$required_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'Required Marker', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'required_field.text' ),
				),
				'font_size'   => array( 'default' => '14px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'required_fields',
				'sub_toggle'  => 'text',
			)
		);

		$section_background = $this->squad_add_background_field(
			esc_html__( 'Section Break Background', 'squad-modules-for-divi' ),
			'sections_wrapper_background',
			'special_fields'
		);
		foreach ( $section_background as &$section_bg_field ) {
			if ( is_array( $section_bg_field ) ) {
				$section_bg_field['sub_toggle'] = 'section';
			}
		}
		unset( $section_bg_field );

		$section_spacing = $this->squad_get_margin_padding_fields(
			'sections_wrapper',
			esc_html__( 'Section Break', 'squad-modules-for-divi' )
		);
		foreach ( $section_spacing as &$section_sp_field ) {
			if ( is_array( $section_sp_field ) ) {
				$section_sp_field['toggle_slug'] = 'special_fields';
				$section_sp_field['sub_toggle']  = 'section';
			}
		}
		unset( $section_sp_field );

		$section_title_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'Section Break Title', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'sections.title' ),
				),
				'font_size'   => array( 'default' => '20px' ),
				'line_height' => array( 'default' => '1.4em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'special_fields',
				'sub_toggle'  => 'section',
			)
		);

		$section_description_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'Section Break Description', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'description.section' ),
				),
				'font_size'   => array( 'default' => '14px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'special_fields',
				'sub_toggle'  => 'section',
			)
		);

		$list_background = $this->squad_add_background_field(
			esc_html__( 'List Field Background', 'squad-modules-for-divi' ),
			'list_fields_wrapper_background',
			'special_fields'
		);
		foreach ( $list_background as &$list_bg_field ) {
			if ( is_array( $list_bg_field ) ) {
				$list_bg_field['sub_toggle'] = 'list';
			}
		}
		unset( $list_bg_field );

		$list_spacing = $this->squad_get_margin_padding_fields(
			'list_fields_wrapper',
			esc_html__( 'List Field', 'squad-modules-for-divi' )
		);
		foreach ( $list_spacing as &$list_sp_field ) {
			if ( is_array( $list_sp_field ) ) {
				$list_sp_field['toggle_slug'] = 'special_fields';
				$list_sp_field['sub_toggle']  = 'list';
			}
		}
		unset( $list_sp_field );

		$list_header_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'List Column Header', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'list_fields.header' ),
				),
				'font_size'   => array( 'default' => '14px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'special_fields',
				'sub_toggle'  => 'list',
			)
		);

		$list_cell_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'List Cell', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'list_fields.cell' ),
				),
				'font_size'   => array( 'default' => '14px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'special_fields',
				'sub_toggle'  => 'list',
			)
		);

		// The buttons that add and remove a row of a list field.
		$complex_button_text = divi_squad()->d4_module_helper->add_font_field(
			esc_html__( 'List Add & Delete Buttons', 'squad-modules-for-divi' ),
			array(
				'css'         => array(
					'main' => $this->squad_get_css_selector_string( 'complex_buttons.add' ) . ', '
						. $this->squad_get_css_selector_string( 'complex_buttons.delete' ),
				),
				'font_size'   => array( 'default' => '14px' ),
				'line_height' => array( 'default' => '1.5em' ),
				'tab_slug'    => 'advanced',
				'toggle_slug' => 'special_fields',
				'sub_toggle'  => 'list',
			)
		);

		return array_merge_recursive(
			$fields,
			$image_choice_background,
			$image_choice_spacing,
			$progress_bar_background,
			$progress_bar_percentage,
			array( 'progress_bar_text' => $progress_bar_text ),
			$progress_bar_spacing,
			$page_steps_spacing,
			$consent_background,
			array( 'consent_description' => $consent_text ),
			$consent_spacing,
			$section_background,
			$section_spacing,
			array(
				'section_title_text'       => $section_title_text,
				'section_description_text' => $section_description_text,
			),
			$list_background,
			$list_spacing,
			array(
				'list_header_text'    => $list_header_text,
				'list_cell_text'      => $list_cell_text,
				'complex_button_text' => $complex_button_text,
				'field_sub_label'     => $field_sub_label_text,
				'required'            => $required_text,
			)
		);
	}

	/**
	 * Get font field configurations
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> Font field configurations
	 */
	protected function squad_get_font_fields(): array {
		$font_fields = array(
			'form_title'         => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Form Title', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => $this->squad_get_css_selector_string( 'typography.title' ),
						'important' => 'all',
					),
					'font_size'   => array( 'default' => '26px' ),
					'line_height' => array( 'default' => '1em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_title',
				)
			),
			'form_description'   => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Form Description', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => $this->squad_get_css_selector_string( 'typography.description' ),
						'important' => 'all',
					),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_description',
				)
			),
			'field_label'        => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field Label', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'typography.labels' ),
						'hover' => $this->squad_get_hover_selector_string( 'typography.labels' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'label',
				)
			),
			'field_input'        => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field Input', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'fields.all' ),
						'hover' => $this->squad_get_hover_selector_string( 'fields.all' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'input',
				)
			),
			'field_description'  => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field Description', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'typography.description' ),
						'hover' => $this->squad_get_hover_selector_string( 'typography.description' ),
					),
					'font_size'   => array( 'default' => '12px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'description',
				)
			),
			'field_placeholder'  => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field Placeholder', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'typography.placeholders' ),
						'hover' => $this->squad_get_hover_selector_string( 'typography.placeholders' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'placeholder',
				)
			),
			'form_button'        => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Submit Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'submit_button.all' ),
						'hover' => $this->squad_get_hover_selector_string( 'submit_button.all' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_button',
				)
			),
			'next_button'        => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Next Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'form_buttons.next' ),
						'hover' => $this->squad_get_hover_selector_string( 'form_buttons.next' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'next',
				)
			),
			'previous_button'    => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Previous Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'form_buttons.previous' ),
						'hover' => $this->squad_get_hover_selector_string( 'form_buttons.previous' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'previous',
				)
			),
			'save_button'        => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Save & Continue Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'form_buttons.save' ),
						'hover' => $this->squad_get_hover_selector_string( 'form_buttons.save' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'save',
				)
			),
			'file_upload_button' => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'File Upload Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'form_buttons.file_upload' ),
						'hover' => $this->squad_get_css_selector_string( 'form_buttons.file_upload_hover' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'file_upload',
				)
			),
			'validation_message' => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Validation Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => $this->squad_get_css_selector_string( 'messages.validation' ) . ' *',
						'important' => 'all',
					),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'messages',
					'sub_toggle'  => 'validation',
				)
			),
			'success_message'    => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Success Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'messages.success' ),
						'hover' => $this->squad_get_hover_selector_string( 'messages.success' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'messages',
					'sub_toggle'  => 'success',
				)
			),
			'field_validation_message' => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field Validation Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => $this->squad_get_css_selector_string( 'messages.field_validation' ),
						'important' => 'all',
					),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'messages',
					'sub_toggle'  => 'field',
				)
			),
			'image_choice_label' => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Checkbox and Radio Label', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'radio_checkbox.label' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'image_choice',
				)
			),
			'error_message'      => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Error Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'  => $this->squad_get_css_selector_string( 'messages.error' ),
						'hover' => $this->squad_get_hover_selector_string( 'messages.error' ),
					),
					'font_size'   => array( 'default' => '14px' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'messages',
					'sub_toggle'  => 'error',
				)
			),
		);

		/**
		 * Filters the font field configurations.
		 *
		 * @since 3.2.0
		 *
		 * @param array $font_fields The font field configurations
		 * @param self  $module      Current module instance
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_font_fields', $font_fields, $this );
	}

	/**
	 * Get border field configurations
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> Border field configurations
	 */
	protected function squad_get_border_fields(): array {
		$border_fields = array(
			'default'            => divi_squad()->d4_module_helper->selectors_default( $this->main_css_element ),
			'wrapper'            => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Form', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'form.wrapper' ),
							'border_styles' => $this->squad_get_css_selector_string( 'form.wrapper' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '0px',
							'color' => '#333333',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'wrapper',
				)
			),
			'form_title'         => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Title', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'typography.title' ),
							'border_styles' => $this->squad_get_css_selector_string( 'typography.title' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_title',
				)
			),
			'form_description'   => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Description', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'typography.description' ),
							'border_styles' => $this->squad_get_css_selector_string( 'typography.description' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_description',
				)
			),
			'field'              => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Field', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'fields.all' ),
							'border_styles' => $this->squad_get_css_selector_string( 'fields.all' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '1px',
							'color' => '#bbbbbb',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field',
				)
			),
			'form_button'        => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Submit Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'submit_button.all' ),
							'border_styles' => $this->squad_get_css_selector_string( 'submit_button.all' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '2px',
							'color' => '#2ea3f2',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_button',
				)
			),
			'next_button'        => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Next Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'form_buttons.next' ),
							'border_styles' => $this->squad_get_css_selector_string( 'form_buttons.next' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'next',
				)
			),
			'previous_button'    => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Previous Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'form_buttons.previous' ),
							'border_styles' => $this->squad_get_css_selector_string( 'form_buttons.previous' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'previous',
				)
			),
			'save_button'        => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Save & Continue Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'form_buttons.save' ),
							'border_styles' => $this->squad_get_css_selector_string( 'form_buttons.save' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'save',
				)
			),
			'file_upload_button' => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'File Upload Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'form_buttons.file_upload' ),
							'border_styles' => $this->squad_get_css_selector_string( 'form_buttons.file_upload' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'file_upload',
				)
			),
			'image_choice'       => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Checkbox and Radio', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' ),
							'border_styles' => $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' ),
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'image_choice',
				)
			),
			'message_validation' => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Validation Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'messages.validation' ),
							'border_styles' => $this->squad_get_css_selector_string( 'messages.validation' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '1px',
							'color' => '#d87b7b',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_validation',
				)
			),
			'message_success'    => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Success Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'messages.success' ),
							'border_styles' => $this->squad_get_css_selector_string( 'messages.success' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '0px',
							'color' => '#46b450',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_success',
				)
			),
			'message_error'      => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Error Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'messages.error' ),
							'border_styles' => $this->squad_get_css_selector_string( 'messages.error' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '0px',
							'color' => '#dc3232',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_error',
				)
			),
			'field_validation_message' => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Field Validation Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->squad_get_css_selector_string( 'messages.field_validation' ),
							'border_styles' => $this->squad_get_css_selector_string( 'messages.field_validation' ),
						),
						'important' => 'all',
					),
					'defaults'    => array(
						'border_radii'  => 'on||||',
						'border_styles' => array(
							'width' => '0px',
							'color' => '#dc3232',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'messages',
					'sub_toggle'  => 'field',
				)
			),
		);

		/**
		 * Filters the border field configurations.
		 *
		 * @since 3.2.0
		 *
		 * @param array $border_fields The border field configurations
		 * @param self  $module        Current module instance
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_border_fields', $border_fields, $this );
	}

	/**
	 * Get box shadow field configurations
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, mixed> Box shadow field configurations
	 */
	protected function squad_get_box_shadow_fields(): array {
		$box_shadow_fields = array(
			'default'            => divi_squad()->d4_module_helper->selectors_default( $this->main_css_element ),
			'wrapper'            => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Form Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'form.wrapper' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'wrapper',
				)
			),
			'form_title'         => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Title Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'typography.title' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_title',
				)
			),
			'form_description'   => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Description Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'typography.description' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_description',
				)
			),
			'field'              => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Field Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'fields.all' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field',
				)
			),
			'form_button'        => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Submit Button Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'submit_button.all' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_button',
				)
			),
			'next_button'        => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Next Button Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'form_buttons.next' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'next',
				)
			),
			'previous_button'    => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Previous Button Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'form_buttons.previous' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'previous',
				)
			),
			'save_button'        => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Save & Continue Button Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'form_buttons.save' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'save',
				)
			),
			'file_upload_button' => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'File Upload Button Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'form_buttons.file_upload' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_buttons',
					'sub_toggle'  => 'file_upload',
				)
			),
			'image_choice'       => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Checkbox and Radio Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'image_choice',
				)
			),
			'message_validation' => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Validation Message Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'messages.validation' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_validation',
				)
			),
			'message_success'    => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Success Message Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'messages.success' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_success',
				)
			),
			'message_error'      => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Error Message Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'messages.error' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_error',
				)
			),
			'field_validation_message' => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Field Validation Message Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'messages.field_validation' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'messages',
					'sub_toggle'  => 'field',
				)
			),
		);

		/**
		 * Filters the box shadow field configurations.
		 *
		 * @since 3.2.0
		 *
		 * @param array $box_shadow_fields The box shadow field configurations
		 * @param self  $module            Current module instance
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_box_shadow_fields', $box_shadow_fields, $this );
	}

	/**
	 * Add transition fields to the provided fields array.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add transition fields to.
	 *
	 * @return void
	 */
	public function squad_add_transition_fields( array &$fields ): void {
		/**
		 * Fires before adding transition fields to the Gravity Forms module.
		 *
		 * @since 3.2.0
		 *
		 * @param array $fields Array of fields to add transition fields to.
		 * @param self  $module Current module instance.
		 */
		do_action( 'divi_squad_module_gravity_forms_before_add_transition_fields', $fields, $this );

		parent::squad_add_transition_fields( $fields );
		$this->squad_add_form_title_transition_fields( $fields );
		$this->squad_add_form_description_transition_fields( $fields );
		$this->squad_add_validation_message_transition_fields( $fields );

		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'field_label_text', $this->squad_get_css_selector_string( 'typography.labels' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'field_sub_label_text', $this->squad_get_css_selector_string( 'typography.sub_labels' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'field_input_text', $this->squad_get_css_selector_string( 'field_elements.input' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'field_description_text', $this->squad_get_css_selector_string( 'description.field' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'field_placeholder_text', $this->squad_get_css_selector_string( 'typography.placeholders' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'section_title_text', $this->squad_get_css_selector_string( 'sections.title' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'section_description_text', $this->squad_get_css_selector_string( 'description.section' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'list_header_text', $this->squad_get_css_selector_string( 'list_fields.header' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'list_cell_text', $this->squad_get_css_selector_string( 'list_fields.cell' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'complex_button_text', $this->squad_get_css_selector_string( 'complex_buttons.add' ) . ', ' . $this->squad_get_css_selector_string( 'complex_buttons.delete' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'consent_description_text', $this->squad_get_css_selector_string( 'consent_field.wrapper' ) );

		/*
		 * Only the required marker has a font field behind it. Transitions for the required
		 * wrapper, input and error state were registered here for years with nothing
		 * defining them, so they bound to no attribute and produced nothing; styling those
		 * needs background and border fields, which neither builder offers.
		 */
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'required_text', $this->squad_get_css_selector_string( 'required_field.text' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'page_steps_text', $this->squad_get_css_selector_string( 'page_steps.step' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'next_button_text', $this->squad_get_css_selector_string( 'form_buttons.next' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'previous_button_text', $this->squad_get_css_selector_string( 'form_buttons.previous' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'save_button_text', $this->squad_get_css_selector_string( 'form_buttons.save' ) );
		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'file_upload_button_text', $this->squad_get_css_selector_string( 'form_buttons.file_upload' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'next_button', $this->squad_get_css_selector_string( 'form_buttons.next' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'previous_button', $this->squad_get_css_selector_string( 'form_buttons.previous' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'save_button', $this->squad_get_css_selector_string( 'form_buttons.save' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'file_upload_button', $this->squad_get_css_selector_string( 'form_buttons.file_upload' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'image_choice', $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'next_button', $this->squad_get_css_selector_string( 'form_buttons.next' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'previous_button', $this->squad_get_css_selector_string( 'form_buttons.previous' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'save_button', $this->squad_get_css_selector_string( 'form_buttons.save' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'file_upload_button', $this->squad_get_css_selector_string( 'form_buttons.file_upload' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'image_choice', $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' ) );

		/**
		 * Fires after adding transition fields to the Gravity Forms module.
		 *
		 * @since 3.2.0
		 *
		 * @param array $fields Array of fields to add transition fields to.
		 * @param self  $module Current module instance.
		 */
		do_action( 'divi_squad_module_gravity_forms_after_add_transition_fields', $fields, $this );
	}

	/**
	 * Add wrapper transition fields.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add wrapper transition fields to.
	 *
	 * @return void
	 */
	protected function squad_add_form_title_transition_fields( array &$fields ): void {
		$fields = array_merge(
			$fields,
			array(
				'form_title_background_color' => array( 'background' => $this->squad_get_css_selector_string( 'typography.title' ) ),
				'form_title_margin'           => array( 'margin' => $this->squad_get_css_selector_string( 'typography.title' ) ),
				'form_title_padding'          => array( 'padding' => $this->squad_get_css_selector_string( 'typography.title' ) ),
			)
		);

		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'form_title_text', $this->squad_get_css_selector_string( 'typography.title' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'form_title', $this->squad_get_css_selector_string( 'typography.title' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'form_title', $this->squad_get_css_selector_string( 'typography.title' ) );
	}

	/**
	 * Add wrapper transition fields.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add wrapper transition fields to.
	 *
	 * @return void
	 */
	protected function squad_add_form_description_transition_fields( array &$fields ): void {
		$fields = array_merge(
			$fields,
			array(
				'form_description_background_color' => array( 'background' => $this->squad_get_css_selector_string( 'typography.description' ) ),
				'form_description_margin'           => array( 'margin' => $this->squad_get_css_selector_string( 'typography.description' ) ),
				'form_description_padding'          => array( 'padding' => $this->squad_get_css_selector_string( 'typography.description' ) ),
			)
		);

		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'form_description_text', $this->squad_get_css_selector_string( 'typography.description' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'form_description', $this->squad_get_css_selector_string( 'typography.description' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'form_description', $this->squad_get_css_selector_string( 'typography.description' ) );
	}

	/**
	 * Add validation message transition fields.
	 *
	 * Adds transition fields for the validation message styling options.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add validation message transition fields to.
	 *
	 * @return void
	 */
	protected function squad_add_validation_message_transition_fields( array &$fields ): void {
		$fields = array_merge(
			$fields,
			array(
				'message_validation_background_color' => array( 'background' => $this->squad_get_css_selector_string( 'messages.validation' ) ),
				'message_validation_margin'           => array( 'margin' => $this->squad_get_css_selector_string( 'messages.validation' ) ),
				'message_validation_padding'          => array( 'padding' => $this->squad_get_css_selector_string( 'messages.validation' ) ),
			)
		);

		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'message_validation_text', $this->squad_get_css_selector_string( 'messages.validation' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'message_validation', $this->squad_get_css_selector_string( 'messages.validation' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'message_validation', $this->squad_get_css_selector_string( 'messages.validation' ) );

		$fields = array_merge(
			$fields,
			array(
				'field_validation_message_background_color' => array( 'background' => $this->squad_get_css_selector_string( 'messages.field_validation' ) ),
				'field_validation_message_margin'           => array( 'margin' => $this->squad_get_css_selector_string( 'messages.field_validation' ) ),
				'field_validation_message_padding'          => array( 'padding' => $this->squad_get_css_selector_string( 'messages.field_validation' ) ),
			)
		);

		divi_squad()->d4_module_helper->fix_fonts_transition( $fields, 'field_validation_message_text', $this->squad_get_css_selector_string( 'messages.field_validation' ) );
		divi_squad()->d4_module_helper->fix_border_transition( $fields, 'field_validation_message', $this->squad_get_css_selector_string( 'messages.field_validation' ) );
		divi_squad()->d4_module_helper->fix_box_shadow_transition( $fields, 'field_validation_message', $this->squad_get_css_selector_string( 'messages.field_validation' ) );
	}

	/**
	 * Get background option fields for various form elements.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, string> An associative array of form elements and their corresponding CSS selectors.
	 */
	protected function squad_get_background_stylesheet_option_fields(): array {
		$parent_fields = parent::squad_get_background_stylesheet_option_fields();

		$parent_fields['form_title_background']         = $this->squad_get_css_selector_string( 'typography.title' );
		$parent_fields['form_description_background']   = $this->squad_get_css_selector_string( 'typography.description' );
		$parent_fields['message_validation_background'] = $this->squad_get_css_selector_string( 'messages.validation' );
		$parent_fields['field_validation_message_background'] = $this->squad_get_css_selector_string( 'messages.field_validation' );
		$parent_fields['next_button_background']        = $this->squad_get_css_selector_string( 'form_buttons.next' );
		$parent_fields['previous_button_background']    = $this->squad_get_css_selector_string( 'form_buttons.previous' );
		$parent_fields['save_button_background']        = $this->squad_get_css_selector_string( 'form_buttons.save' );
		$parent_fields['file_upload_button_background'] = $this->squad_get_css_selector_string( 'form_buttons.file_upload' );
		$parent_fields['image_choice_background']       = $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' );

		return $parent_fields;
	}

	/**
	 * Get margin and padding option fields for various form elements.
	 *
	 * This method defines the selectors for applying margin and padding styles
	 * to different components of the form, such as the wrapper, fields, buttons,
	 * and message areas.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @return array<string, string> An associative array of form elements and their corresponding CSS selectors.
	 */
	protected function squad_get_margin_padding_stylesheet_option_fields(): array {
		$parent_fields = parent::squad_get_margin_padding_stylesheet_option_fields();

		$parent_fields['form_title']         = $this->squad_get_css_selector_string( 'typography.title' );
		$parent_fields['form_description']   = $this->squad_get_css_selector_string( 'typography.description' );
		$parent_fields['validation_message'] = $this->squad_get_css_selector_string( 'messages.validation' );
		$parent_fields['field_validation_message'] = $this->squad_get_css_selector_string( 'messages.field_validation' );
		$parent_fields['next_button']        = $this->squad_get_css_selector_string( 'form_buttons.next' );
		$parent_fields['previous_button']    = $this->squad_get_css_selector_string( 'form_buttons.previous' );
		$parent_fields['save_button']        = $this->squad_get_css_selector_string( 'form_buttons.save' );
		$parent_fields['file_upload_button'] = $this->squad_get_css_selector_string( 'form_buttons.file_upload' );
		$parent_fields['image_choice']       = $this->squad_get_css_selector_string( 'radio_checkbox.wrapper' );

		return $parent_fields;
	}

	/**
	 * Get module stylesheet selectors.
	 *
	 * @since  4.6.2
	 * @access protected
	 *
	 * @param array<string, mixed> $attrs List of attributes.
	 *
	 * @return array<string, mixed> Array of stylesheet selectors.
	 */
	protected function squad_get_module_stylesheet_selectors( array $attrs ): array {
		$options = parent::squad_get_module_stylesheet_selectors( $attrs );

		$this->squad_add_form_variable_stylesheet_option( $options, $attrs );

		return $options;
	}

	/**
	 * Add checkbox and radio options to the stylesheet selectors.
	 *
	 * Extends the shared parent options with the Gravity Forms checked-label colour,
	 * scoped to the choice labels that belong to a selected option.
	 *
	 * @since  4.6.2
	 * @access protected
	 *
	 * @param array<string, mixed> $options Array of options to add checkbox and radio options to.
	 *
	 * @return void
	 */
	protected function squad_add_checkbox_radio_stylesheet_options( array &$options ): void {
		parent::squad_add_checkbox_radio_stylesheet_options( $options );

		$checked_label_selector = $this->squad_get_css_selector_string( 'radio_checkbox.label.radio_checked' ) . ', '
			. $this->squad_get_css_selector_string( 'radio_checkbox.label.checkbox_checked' );

		$options['form_ch_rad_checked_color'] = array(
			'type'         => 'default',
			'selector'     => $checked_label_selector,
			'css_property' => 'color',
			'data_type'    => 'text',
		);
	}

	/**
	 * Add checkbox and radio transition fields.
	 *
	 * Extends the shared parent transitions with the Gravity Forms checked-label colour.
	 *
	 * @since  4.6.2
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add checkbox and radio transition fields to.
	 *
	 * @return void
	 */
	protected function squad_add_checkbox_radio_transition_fields( array &$fields ): void {
		parent::squad_add_checkbox_radio_transition_fields( $fields );

		$fields['form_ch_rad_checked_color'] = array(
			'color' => $this->squad_get_css_selector_string( 'radio_checkbox.label.radio_checked' ) . ', '
				. $this->squad_get_css_selector_string( 'radio_checkbox.label.checkbox_checked' ),
		);
	}

	/**
	 * Add form variable options to the stylesheet selectors.
	 *
	 * @since  3.2.0
	 * @access protected
	 *
	 * @param array<string, mixed> $options Array of options to add button width option to.
	 * @param array<string, mixed> $attrs   List of attributes.
	 *
	 * @return void
	 */
	protected function squad_add_form_variable_stylesheet_option( array &$options, array $attrs ): void {
		$options['fields_wrapper_column_gap'] = array(
			'type'           => 'default',
			'selector'       => $this->fields_wrapper_selector,
			'hover_selector' => $this->squad_get_hover_selector( $this->fields_wrapper_selector ),
			'css_property'   => '--gf-form-gap-x',
			'data_type'      => 'range',
		);
		$options['fields_wrapper_row_gap'] = array(
			'type'           => 'default',
			'selector'       => $this->fields_wrapper_selector,
			'hover_selector' => $this->squad_get_hover_selector( $this->fields_wrapper_selector ),
			'css_property'   => '--gf-form-gap-y',
			'data_type'      => 'range',
		);

		$options['wrapper_footer_margin_start'] = array(
			'type'           => 'default',
			'selector'       => $this->form_footer_selector,
			'hover_selector' => $this->squad_get_hover_selector( $this->form_footer_selector ),
			'css_property'   => '--gf-form-footer-margin-y-start',
			'data_type'      => 'range',
		);
		$options['wrapper_footer_margin_end'] = array(
			'type'           => 'default',
			'selector'       => $this->form_footer_selector,
			'hover_selector' => $this->squad_get_hover_selector( $this->form_footer_selector ),
			'css_property'   => '--gf-form-footer-margin-y-end',
			'data_type'      => 'range',
		);
	}

	/**
	 * Get the form HTML.
	 *
	 * Retrieves the HTML for the selected Gravity Form.
	 *
	 * @since  1.2.0
	 * @access public
	 * @static
	 *
	 * @param array<string, string> $attrs List of attributes.
	 *
	 * @return string The HTML of the selected form or an empty string if no form is selected.
	 */
	public static function squad_form_styler__get_form_html( array $attrs ): string {
		/**
		 * Filters the form attributes before generating HTML.
		 *
		 * @since 3.2.0
		 *
		 * @param array $attrs The form attributes.
		 */
		$attrs = (array) apply_filters( 'divi_squad_module_gravity_forms_get_form_html_attrs', $attrs );

		if ( ! function_exists( '\gravity_form' ) || '' === ( $attrs['form_id'] ?? '' ) || divi_squad()->forms_element::DEFAULT_FORM_ID === $attrs['form_id'] ) {
			return '';
		}

		$form_id_hash = $attrs['form_id'];
		$form_id_raw  = divi_squad()->memory->get( "form_id_original_$form_id_hash", '' );

		if ( '' === $form_id_raw ) {
			$collection = divi_squad()->forms_element->get_forms_by( 'gravity_forms', 'id' );

			/**
			 * Filters the form collection before generating HTML.
			 *
			 * @since 3.2.0
			 *
			 * @param array $collection The form collection.
			 * @param array $attrs      The form attributes.
			 */
			$collection = (array) apply_filters( 'divi_squad_module_gravity_forms_collection', $collection, $attrs );

			if ( ! isset( $collection[ $attrs['form_id'] ] ) ) {
				return '';
			}

			$form_id_raw = $collection[ $attrs['form_id'] ];
			divi_squad()->memory->set( "form_id_original_$form_id_hash", $form_id_raw );
			divi_squad()->memory->sync_data();
		}

		$form_title       = isset( $attrs['form_title__enable'] ) && 'on' === $attrs['form_title__enable'];
		$form_description = isset( $attrs['form_description__enable'] ) && 'on' === $attrs['form_description__enable'];
		$form_ajax        = isset( $attrs['form_with_ajax__enable'] ) && 'on' === $attrs['form_with_ajax__enable'];

		$html = (string) \gravity_form( $form_id_raw, $form_title, $form_description, false, null, $form_ajax, 0, false );

		/**
		 * Filters the processed form HTML.
		 *
		 * @since 3.2.0
		 *
		 * @param string $html        The processed form HTML.
		 * @param int    $form_id_raw The form ID.
		 * @param array  $attrs       The form attributes.
		 */
		return apply_filters( 'divi_squad_module_gravity_forms_processed_form_html', $html, $form_id_raw, $attrs );
	}
}
