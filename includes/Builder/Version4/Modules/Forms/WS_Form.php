<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Form Styler Module Class for WS Form
 *
 * This file contains the WS_Form class which extends the Form_Styler
 * to provide custom styling options for WS Form within the Divi Builder.
 *
 * @since   5.0.1
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version4\Modules\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Builder\Shared\WS_Form_Preview;
use DiviSquad\Builder\Version4\Abstracts\Module\Form_Styler;
use DiviSquad\Utils\Divi as DiviUtil;
use Exception;
use Throwable;

/**
 * Form Styler Module Class for WS Form
 *
 * Extends the Form_Styler base class to provide specific styling and functionality
 * for WS Form within the Divi Builder interface.
 *
 * Every selector below comes from WS Form' own renderer rather than from a sampled page, so
 * it holds for a form built out of any field types. WS Form is built on WP User Frontend and
 * keeps its `wpuf-` vocabulary: `includes/class-frontend-form.php` prints
 * `<form class="wpuf-form-add …">` around `<ul class="wpuf-form form-label-{position}">`, and
 * each field is an `<li class="wpuf-el …">` holding `<div class="wpuf-label"><label>` and
 * `<div class="wpuf-fields">`; help text is `span.wpuf-help`
 * (`includes/fields/class-abstract-fields.php`); the submit is its own
 * `<li class="wpuf-submit">` holding an `input[type=submit]`. Messages are written by the
 * frontend script rather than PHP (`assets/wpuf/js/frontend-form.js`): `.wpuf-success`,
 * the form-level `.wpuf-errors` and the per-field `.wpuf-error-msg`.
 *
 * @since   5.0.1
 * @package DiviSquad
 */
class WS_Form extends Form_Styler {

	/**
	 * Module initialization.
	 *
	 * Sets up the module name, slug, and other initial properties.
	 * Also initializes the selectors used throughout the module.
	 *
	 * @since  5.0.0
	 * @access public
	 *
	 * @return void
	 */
	public function init(): void {
		/**
		 * Fires before the WS_Form module is initialized.
		 *
		 * @since 5.0.0
		 *
		 * @param self $module The current module instance.
		 */
		do_action( 'divi_squad_before_module_ws_form_init', $this );

		$this->name      = esc_html__( 'WS Form', 'squad-modules-for-divi' );
		$this->plural    = esc_html__( 'WS Form', 'squad-modules-for-divi' );
		$this->icon_path = divi_squad()->get_icon_path( 'ws-form.svg' );

		$this->slug             = 'disq_form_styler_ws_form';
		$this->vb_support       = 'on';
		$this->main_css_element = "%%order_class%%.$this->slug";

		/**
		 * Filters the module icon path.
		 *
		 * @since 5.0.0
		 *
		 * @param string $icon_path The current icon path.
		 * @param self   $module    The current module instance.
		 */
		$this->icon_path = apply_filters( 'divi_squad_module_ws_form_icon_path', $this->icon_path, $this );

		$this->squad_utils = divi_squad()->d4_module_helper->connect( $this );

		// Get and filter CSS selectors.
		$selectors = $this->squad_get_css_selectors();

		/**
		 * Filters the CSS selectors for the WS_Form module.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, array<string, string>> $selectors The default CSS selectors.
		 * @param self                                 $module    The current module instance.
		 */
		$this->squad_css_selectors = apply_filters( 'divi_squad_form_styler_module_ws_form_css_selectors', $selectors, $this );

		$this->squad_init_selectors();

		/**
		 * Fires after the WS_Form module has been initialized.
		 *
		 * @since 5.0.0
		 *
		 * @param self $module The current module instance.
		 */
		do_action( 'divi_squad_after_module_ws_form_init', $this );
	}

	/**
	 * Get settings modal toggles for the module.
	 *
	 * @since  5.0.0
	 * @access public
	 *
	 * @return array<string, array<string, mixed>> Array of toggle settings
	 */
	public function get_settings_modal_toggles(): array {
		$toggles = parent::get_settings_modal_toggles();

		// Add WS_Form-specific toggle sections.
		$ws_form_toggles = array(
			'field_description' => array(
				'title'    => esc_html__( 'Field Description', 'squad-modules-for-divi' ),
				'priority' => 45,
			),
			'field_validation'  => array(
				'title'    => esc_html__( 'Field Validation', 'squad-modules-for-divi' ),
				'priority' => 50,
			),
		);

		/**
		 * Filters the WS_Form-specific toggle sections.
		 *
		 * @since 5.0.0
		 *
		 * @param array $ws_form_toggles The WS_Form-specific toggles
		 * @param array $toggles               The base toggles
		 */
		$ws_form_toggles = apply_filters( 'divi_squad_module_ws_form_toggles', $ws_form_toggles, $toggles );

		$toggles['advanced']['toggles'] = array_merge(
			$toggles['advanced']['toggles'],
			$ws_form_toggles
		);

		return $toggles;
	}

	/**
	 * Get advanced fields configuration for the module.
	 *
	 * @since  5.0.0
	 * @access public
	 *
	 * @return array<string, mixed> Advanced fields configuration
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
		 * Filters the advanced fields configuration for the WS_Form module.
		 *
		 * @since 5.0.0
		 *
		 * @param array $advanced_fields The advanced fields configuration.
		 * @param self  $module          The current module instance.
		 */
		return apply_filters( 'divi_squad_module_ws_form_advanced_fields', $advanced_fields, $this );
	}

	/**
	 * Render module output.
	 *
	 * @since  5.0.0
	 * @access public
	 *
	 * @param array<array-key, mixed> $attrs       List of unprocessed attributes.
	 * @param string                  $content     Content being processed.
	 * @param string                  $render_slug Slug of module that is used for rendering output.
	 *
	 * @return string Module's rendered output
	 * @throws Exception If there's an error during rendering.
	 */
	public function render( $attrs, $content, $render_slug ): string {
		try {
			/**
			 * Fires before the WS_Form module is rendered.
			 *
			 * @since 5.0.0
			 *
			 * @param array $attrs  The module attributes.
			 * @param self  $module The current module instance.
			 */
			do_action( 'divi_squad_before_module_ws_form_render', $attrs, $this );

			// Check if WS_Form is installed.
			if ( ! defined( 'WS_FORM_VERSION' ) ) {
				$message = esc_html__( 'WS Form plugin is not installed or activated. Please install and activate the plugin to use this module.', 'squad-modules-for-divi' );

				/**
				 * Filters the message shown when WS_Form is not installed.
				 *
				 * @since 5.0.0
				 *
				 * @param string $message The default message.
				 * @param array  $attrs   The module attributes.
				 */
				$message = apply_filters( 'divi_squad_module_ws_form_not_activated_message', $message, $attrs );

				return $this->render_notice( $message, 'error' );
			}

			$form_html = static::squad_form_styler__get_form_html( $attrs );

			// If no form HTML, return empty string.
			if ( '' === $form_html ) {

				// If no form is selected in Visual Builder, return notice.
				if ( DiviUtil::is_fb_enabled() ) {
					$message = esc_html__( 'Please select a form to display.', 'squad-modules-for-divi' );

					/**
					 * Filters the message shown when no form is selected.
					 *
					 * @since 5.0.0
					 *
					 * @param string $message The default message.
					 * @param array  $attrs   The module attributes.
					 */
					$message = apply_filters( 'divi_squad_module_ws_form_no_form_message_vb', $message, $attrs );

					return $this->render_notice( $message, 'warning' );
				}

				// If no form is selected in the frontend, return empty string.
				if ( is_user_logged_in() ) {
					$message = esc_html__( 'No form selected from the WS Form Settings.', 'squad-modules-for-divi' );

					/**
					 * Filters the message shown when no form is selected.
					 *
					 * @since 5.0.0
					 *
					 * @param string $message The default message.
					 * @param array  $attrs   The module attributes.
					 */
					$message = apply_filters( 'divi_squad_module_ws_form_no_form_message_frontend', $message, $attrs );

					return $this->render_notice( $message, 'warning' );
				}

				/**
				 * Filters the empty form HTML output.
				 *
				 * @since 5.0.0
				 *
				 * @param string $form_html The default empty form HTML.
				 * @param array  $attrs     The module attributes.
				 * @param self   $module    The current module instance.
				 */
				return apply_filters( 'divi_squad_module_ws_form_empty_form_html', '', $attrs, $this );
			}

			// Generate styles.
			$this->squad_generate_all_styles( $attrs );

			/**
			 * Filters the final HTML output of the WS_Form module.
			 *
			 * @since 5.0.0
			 *
			 * @param string $form_html The form HTML.
			 * @param array  $attrs     The module attributes.
			 * @param self   $module    The current module instance.
			 */
			return apply_filters( 'divi_squad_module_ws_form_form_html', $form_html, $attrs, $this );
		} catch ( Throwable $e ) {
			$this->log_error(
				$e,
				array(
					'attrs'       => $attrs,
					'render_slug' => $render_slug,
					'module'      => 'WS Form',
					'method'      => 'render',
					'message'     => 'Error occurred while rendering WS Form module',
				)
			);

			return $this->render_error_message();
		}
	}

	/**
	 * Get CSS selectors for the WS_Form module.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, array<string, string>> An associative array of CSS selectors.
	 */
	protected function squad_get_css_selectors(): array {
		$css_selectors = array(
			'form'          => array(
				// WS Form puts the same element to both jobs: `.wsf-form` is the <form>.
				'wrapper' => "$this->main_css_element .wsf-form",
				'form'    => "$this->main_css_element .wsf-form",

				/*
				 * There is no footer element. WS Form lays a form out as a grid and marks the
				 * submit field's own wrapper `wsf-bottom`, which is the closest thing to the
				 * footer the other stylers style.
				 */
				'footer'  => "$this->main_css_element .wsf-field-wrapper.wsf-bottom",
			),
			'fields'        => array(
				'all'      => $this->get_field_selector(),
				'input'    => "$this->main_css_element input.wsf-field",
				'textarea' => "$this->main_css_element textarea.wsf-field",
				'select'   => "$this->main_css_element select.wsf-field",
			),
			'typography'    => array(

				/*
				 * `.wsf-label` is the `<label>` itself, not a wrapper — WS Form puts the
				 * wrapper (`.wsf-label-wrapper`) to work on column layout and leaves the
				 * label carrying only the text.
				 */
				'labels'       => "$this->main_css_element .wsf-label",

				// Per-field help text; `wsf-help-pre` and `wsf-help-post` are the same element
				// above or below the control, and both carry `wsf-help`.
				'descriptions' => "$this->main_css_element .wsf-help",

				'placeholders' => array(
					'normal' => "$this->main_css_element input.wsf-field::placeholder, $this->main_css_element textarea.wsf-field::placeholder",
					'hover'  => "$this->main_css_element input.wsf-field:hover::placeholder, $this->main_css_element textarea.wsf-field:hover::placeholder",
				),
			),
			'submit_button' => array(

				/*
				 * `wsf-button-primary` is the submit's own modifier; `wsf-button` alone also
				 * matches WS Form's secondary and reset buttons, which a Submit Button group
				 * should not restyle.
				 */
				'all' => "$this->main_css_element button.wsf-button-primary",
			),
			'messages'      => array(
				// Per-field, drawn against every field and revealed on failure.
				'validation' => "$this->main_css_element .wsf-invalid-feedback",

				// Form-level. WS Form builds both from the same `wsf-alert` mask and separates
				// them by modifier, so neither can be selected on `wsf-alert` alone.
				'error'      => "$this->main_css_element .wsf-alert-danger",
				'success'    => "$this->main_css_element .wsf-alert-success",
			),
		);

		/**
		 * Filters the CSS selectors for the WS_Form module.
		 *
		 * @since 5.0.0
		 *
		 * @param array $css_selectors The default CSS selectors.
		 * @param self  $module        The current module instance.
		 */
		return apply_filters( 'divi_squad_module_ws_form_css_selectors', $css_selectors, $this );
	}

	/**
	 * Initialize selectors for the form styler.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return void
	 */
	protected function squad_init_selectors(): void {
		$this->form_selector            = $this->squad_get_css_selector_string( 'form.form' );
		$this->field_selector           = $this->squad_get_css_selector_string( 'fields.all' );
		$this->form_footer_selector     = $this->squad_get_css_selector_string( 'form.footer' );
		$this->select_field_selector    = $this->squad_get_css_selector_string( 'fields.select' );
		$this->submit_button_selector   = $this->squad_get_css_selector_string( 'submit_button.all' );
		$this->error_message_selector   = $this->squad_get_css_selector_string( 'messages.error' );
		$this->success_message_selector = $this->squad_get_css_selector_string( 'messages.success' );

		/**
		 * Fires after the selectors have been initialized for the WS_Form module.
		 *
		 * @since 5.0.0
		 *
		 * @param self $module The current module instance.
		 */
		do_action( 'divi_squad_module_ws_form_after_init_selectors', $this );
	}

	/**
	 * Get module stylesheet selectors.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @param array<array-key, mixed> $attrs List of attributes.
	 *
	 * @return array<string, mixed> Array of stylesheet selectors
	 */
	protected function squad_get_module_stylesheet_selectors( array $attrs ): array {
		/**
		 * Fires before getting module stylesheet selectors.
		 *
		 * @since 5.0.0
		 *
		 * @param array $attrs  Module attributes
		 * @param self  $module Current module instance
		 */
		do_action( 'divi_squad_module_ws_form_before_get_stylesheet_selectors', $attrs, $this );

		$options = parent::squad_get_module_stylesheet_selectors( $attrs );

		// Add WS_Form-specific style options.
		$forms_options = array(
			'validation_text_color' => array(
				'type'         => 'color',
				'selector'     => $this->squad_get_css_selector_string( 'messages.validation' ),
				'css_property' => 'color',
			),
		);

		/**
		 * Filters the WS_Form-specific style options.
		 *
		 * @since 5.0.0
		 *
		 * @param array $forms_options The WS_Form-specific options
		 * @param array $options       The base options
		 * @param array $attrs         Module attributes
		 */
		$forms_options = apply_filters( 'divi_squad_module_ws_form_style_options', $forms_options, $options, $attrs );

		$options = array_merge( $options, $forms_options );

		/**
		 * Filters the final stylesheet selectors.
		 *
		 * @since 5.0.0
		 *
		 * @param array $options The combined style options
		 * @param array $attrs   Module attributes
		 * @param self  $module  Current module instance
		 */
		return apply_filters( 'divi_squad_module_ws_form_stylesheet_selectors', $options, $attrs, $this );
	}

	/**
	 * Get background option fields for various form elements.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, string> An associative array of form elements and their corresponding CSS selectors.
	 */
	protected function squad_get_background_stylesheet_option_fields(): array {
		$parent_fields = parent::squad_get_background_stylesheet_option_fields();

		$parent_fields['message_validation_background'] = $this->squad_get_css_selector_string( 'messages.validation' );

		return $parent_fields;
	}

	/**
	 * Get margin and padding option fields for various form elements.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, string> An associative array of form elements and their corresponding CSS selectors.
	 */
	protected function squad_get_margin_padding_stylesheet_option_fields(): array {
		$parent_fields = parent::squad_get_margin_padding_stylesheet_option_fields();

		$parent_fields['message_validation']  = $this->squad_get_css_selector_string( 'messages.validation' );
		$parent_fields['field_description']   = $this->squad_get_css_selector_string( 'typography.descriptions' );

		return $parent_fields;
	}

	/**
	 * Get general fields for the module.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> Array of general fields.
	 */
	protected function squad_get_general_fields(): array {
		$fields = array(
			'form_id'               => divi_squad()->d4_module_helper->add_select_box_field(
				esc_html__( 'Form', 'squad-modules-for-divi' ),
				array(
					'description'      => esc_html__( 'Choose the WS Form form to display.', 'squad-modules-for-divi' ),
					'options'          => divi_squad()->forms_element->get_forms_by( 'ws_form' ),
					'computed_affects' => array( '__forms' ),
					'tab_slug'         => 'general',
					'toggle_slug'      => 'forms',
				)
			),
			'form_messages__enable' => divi_squad()->d4_module_helper->add_yes_no_field(
				esc_html__( 'Show Error & Success Messages', 'squad-modules-for-divi' ),
				array(
					'description'      => esc_html__( 'Display error and success messages in the Visual Builder.', 'squad-modules-for-divi' ),
					'default_on_front' => 'off',
					'tab_slug'         => 'general',
					'toggle_slug'      => 'forms',
				)
			),
			'__forms'               => array(
				'type'                => 'computed',
				'computed_callback'   => array( static::class, 'squad_form_styler__get_preview_html' ),
				'computed_depends_on' => array( 'form_id' ),
			),
		);

		/**
		 * Filters the general fields for the WS_Form module.
		 *
		 * @since 5.0.0
		 *
		 * @param array $fields The default general fields.
		 * @param self  $module The current module instance.
		 */
		return apply_filters( 'divi_squad_module_ws_form_general_fields', $fields, $this );
	}

	/**
	 * Get removable fields for the module.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<int, string> Array of removable fields.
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
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> Array of design fields.
	 */
	protected function squad_get_design_fields(): array {
		$parent_fields             = parent::squad_get_design_fields();
		$validation_message_fields = $this->squad_get_validation_message_fields();
		$description_fields        = $this->squad_get_field_description_fields();

		return array_merge_recursive(
			$parent_fields,
			$validation_message_fields,
			$description_fields
		);
	}

	/**
	 * Get validation message fields for the module.
	 *
	 * Defines the fields related to the validation message styling.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> An array of validation message field definitions.
	 */
	protected function squad_get_validation_message_fields(): array {
		$background_fields     = $this->squad_add_background_field(
			esc_html__( 'Validation Message Background', 'squad-modules-for-divi' ),
			'message_validation_background',
			'field_validation'
		);
		$margin_padding_fields = $this->squad_get_margin_padding_fields(
			'message_validation',
			esc_html__( 'Validation Message', 'squad-modules-for-divi' )
		);

		// Re-home margin/padding under the field_validation toggle (the helper defaults to the field prefix).
		foreach ( $margin_padding_fields as &$margin_padding_field ) {
			if ( is_array( $margin_padding_field ) ) {
				$margin_padding_field['toggle_slug'] = 'field_validation';
			}
		}
		unset( $margin_padding_field );

		return array_merge_recursive( $background_fields, $margin_padding_fields );
	}

	/**
	 * Get field description fields for the module.
	 *
	 * Per-field help text is rendered by WS Form as `span.wpuf-help`, which most sibling stylers
	 * have no equivalent for.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> An array of field description field definitions.
	 */
	protected function squad_get_field_description_fields(): array {
		$margin_padding_fields = $this->squad_get_margin_padding_fields(
			'field_description',
			esc_html__( 'Field Description', 'squad-modules-for-divi' )
		);

		foreach ( $margin_padding_fields as &$margin_padding_field ) {
			if ( is_array( $margin_padding_field ) ) {
				$margin_padding_field['toggle_slug'] = 'field_description';
			}
		}
		unset( $margin_padding_field );

		return $margin_padding_fields;
	}

	/**
	 * Add transition fields to the provided fields array.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add transition fields to.
	 *
	 * @return void
	 */
	protected function squad_add_transition_fields( array &$fields ): void {
		parent::squad_add_transition_fields( $fields );

		$this->squad_add_validation_message_transition_fields( $fields );
	}

	/**
	 * Add validation message transition fields.
	 *
	 * Adds transition fields for the validation message and field description styling
	 * options.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @param array<string, mixed> $fields Array of fields to add validation message transition fields to.
	 *
	 * @return void
	 */
	protected function squad_add_validation_message_transition_fields( array &$fields ): void {
		$fields['message_validation_background_color'] = array( 'background' => $this->squad_get_css_selector_string( 'messages.validation' ) );
		$fields['message_validation_margin']           = array( 'margin' => $this->squad_get_css_selector_string( 'messages.validation' ) );
		$fields['message_validation_padding']          = array( 'padding' => $this->squad_get_css_selector_string( 'messages.validation' ) );
		$fields['field_description_margin']            = array( 'margin' => $this->squad_get_css_selector_string( 'typography.descriptions' ) );
		$fields['field_description_padding']           = array( 'padding' => $this->squad_get_css_selector_string( 'typography.descriptions' ) );
	}

	/**
	 * Get the field selector.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return string The field selector.
	 */
	protected function get_field_selector(): string {
		/*
		 * Every WS Form control carries `wsf-field` whatever its tag — verified on `input`,
		 * `textarea`, `select` and `checkbox` — so unlike the sibling stylers this does not
		 * need to enumerate input types. `.wsf-field` alone would also catch the checkbox and
		 * radio, which have their own group, so those two are excluded.
		 */
		$selectors = array(
			"$this->main_css_element input.wsf-field:not([type=checkbox]):not([type=radio])",
			"$this->main_css_element select.wsf-field",
			"$this->main_css_element textarea.wsf-field",
		);

		/**
		 * Filters the field selectors for the WS_Form module.
		 *
		 * @since 5.0.1
		 *
		 * @param array $selectors The field selectors.
		 * @param self  $module    The current module instance.
		 */
		$selectors = apply_filters( 'divi_squad_module_ws_form_field_selectors', $selectors, $this );

		return implode( ', ', $selectors );
	}

	/**
	 * Get font field configurations.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> Font field configurations.
	 */
	protected function squad_get_font_fields(): array {
		$font_fields = array(
			'field_label_text'       => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Label', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => $this->squad_get_css_selector_string( 'typography.labels' ),
						'important' => 'all',
					),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'label',
				)
			),
			'field_text'             => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => $this->squad_get_css_selector_string( 'fields.all' ),
						'important' => 'all',
					),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'input',
				)
			),
			'placeholder_text'       => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Placeholder', 'squad-modules-for-divi' ),
				array(
					'css'         => array( 'main' => $this->squad_get_css_selector_string( 'typography.placeholders' ) ),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_elements',
					'sub_toggle'  => 'placeholder',
				)
			),
			'field_description_text' => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Field Description', 'squad-modules-for-divi' ),
				array(
					'css'         => array( 'main' => $this->squad_get_css_selector_string( 'typography.descriptions' ) ),
					'font_size'   => array( 'default' => '13px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field_description',
				)
			),
			'message_error_text'     => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Error Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array( 'main' => $this->error_message_selector ),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_error_text',
				)
			),
			'message_success_text'   => divi_squad()->d4_module_helper->add_font_field(
				esc_html__( 'Success Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array( 'main' => $this->success_message_selector ),
					'font_size'   => array( 'default' => '14px' ),
					'line_height' => array( 'default' => '1.5em' ),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_success_text',
				)
			),
		);

		/**
		 * Filters the font field configurations.
		 *
		 * @since 5.0.0
		 *
		 * @param array $font_fields The font field configurations.
		 * @param self  $module      Current module instance.
		 */
		return apply_filters( 'divi_squad_module_ws_form_font_fields', $font_fields, $this );
	}

	/**
	 * Get border field configurations.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> Border field configurations.
	 */
	protected function squad_get_border_fields(): array {
		$border_fields = array(
			'default'         => divi_squad()->d4_module_helper->selectors_default( $this->main_css_element ),
			'field'           => divi_squad()->d4_module_helper->add_border_field(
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
							'color' => '#ddd',
							'style' => 'solid',
						),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field',
				)
			),
			'form_button'     => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Submit Button', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->submit_button_selector,
							'border_styles' => $this->submit_button_selector,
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
			'message_error'   => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Error Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->error_message_selector,
							'border_styles' => $this->error_message_selector,
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_error',
				)
			),
			'message_success' => divi_squad()->d4_module_helper->add_border_field(
				esc_html__( 'Success Message', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main'      => array(
							'border_radii'  => $this->success_message_selector,
							'border_styles' => $this->success_message_selector,
						),
						'important' => 'all',
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_success',
				)
			),
		);

		/**
		 * Filters the border field configurations.
		 *
		 * @since 5.0.0
		 *
		 * @param array $border_fields The border field configurations.
		 * @param self  $module        Current module instance.
		 */
		return apply_filters( 'divi_squad_module_ws_form_border_fields', $border_fields, $this );
	}

	/**
	 * Get box shadow field configurations.
	 *
	 * @since  5.0.0
	 * @access protected
	 *
	 * @return array<string, mixed> Box shadow field configurations.
	 */
	protected function squad_get_box_shadow_fields(): array {
		$box_shadow_fields = array(
			'default'         => divi_squad()->d4_module_helper->selectors_default( $this->main_css_element ),
			'field'           => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Field Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->squad_get_css_selector_string( 'fields.all' ),
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'field',
				)
			),
			'form_button'     => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Submit Button Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->submit_button_selector,
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'form_button',
				)
			),
			'message_error'   => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Error Message Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->error_message_selector,
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_error',
				)
			),
			'message_success' => divi_squad()->d4_module_helper->add_box_shadow_field(
				esc_html__( 'Success Message Box Shadow', 'squad-modules-for-divi' ),
				array(
					'css'         => array(
						'main' => $this->success_message_selector,
					),
					'tab_slug'    => 'advanced',
					'toggle_slug' => 'message_success',
				)
			),
		);

		/**
		 * Filters the box shadow field configurations.
		 *
		 * @since 5.0.0
		 *
		 * @param array $box_shadow_fields The box shadow field configurations.
		 * @param self  $module            Current module instance.
		 */
		return apply_filters( 'divi_squad_module_ws_form_box_shadow_fields', $box_shadow_fields, $this );
	}

	/**
	 * Get the form HTML.
	 *
	 * @since  5.0.0
	 * @access public
	 * @static
	 *
	 * @param array<string, mixed> $attrs List of module attributes.
	 *
	 * @return string The HTML of the selected form or empty string if no form selected.
	 */
	public static function squad_form_styler__get_form_html( array $attrs ): string {
		/**
		 * Filters the form attributes before generating HTML.
		 *
		 * @since 5.0.0
		 *
		 * @param array $attrs The form attributes.
		 */
		$attrs = (array) apply_filters( 'divi_squad_module_ws_form_get_form_html_attrs', $attrs );

		if ( ! defined( 'WS_FORM_VERSION' ) || '' === ( $attrs['form_id'] ?? '' ) || divi_squad()->forms_element::DEFAULT_FORM_ID === $attrs['form_id'] ) {
			return '';
		}

		$form_id_hash = $attrs['form_id'];
		$form_id_raw  = divi_squad()->memory->get( "form_id_original_$form_id_hash", '' );

		if ( '' === $form_id_raw ) {
			$collection = divi_squad()->forms_element->get_forms_by( 'ws_form', 'id' );

			/**
			 * Filters the forms collection before form selection.
			 *
			 * @since 5.0.0
			 *
			 * @param array $collection The forms collection.
			 * @param array $attrs      The form attributes.
			 */
			$collection = (array) apply_filters( 'divi_squad_module_ws_form_forms_collection', $collection, $attrs );

			if ( ! isset( $collection[ $attrs['form_id'] ] ) ) {
				return '';
			}

			$form_id_raw = $collection[ $attrs['form_id'] ];
			divi_squad()->memory->set( "form_id_original_$form_id_hash", $form_id_raw );
			divi_squad()->memory->sync_data();
		}

		$shortcode = sprintf( '[ws_form id="%s"]', esc_attr( $form_id_raw ) );

		/**
		 * Filters the WS_Form shortcode before processing.
		 *
		 * @since 5.0.1
		 *
		 * @param string $shortcode The form shortcode. Default is [ws_form id="form_id"].
		 * @param string $form_id   The form ID.
		 * @param array  $attrs     The form attributes.
		 */
		$shortcode = apply_filters( 'divi_squad_module_ws_form_form_shortcode', $shortcode, $form_id_raw, $attrs );

		$html = do_shortcode( $shortcode );

		/**
		 * Filters the form HTML after shortcode processing.
		 *
		 * @since 5.0.0
		 *
		 * @param string $html      The processed form HTML.
		 * @param string $form_id   The form ID.
		 * @param string $shortcode The original shortcode.
		 * @param array  $attrs     The form attributes.
		 */
		return apply_filters( 'divi_squad_module_ws_form_processed_form_html', $html, $form_id_raw, $shortcode, $attrs );
	}

	/**
	 * Get the reconstructed form HTML for the Visual Builder canvas.
	 *
	 * This backs the `__forms` computed field, which only the builder reads; the published page
	 * goes through {@see static::render()} and embeds the real shortcode.
	 *
	 * The split exists because WS Form renders nothing server-side. `[ws_form]` returns an empty
	 * `<form>` element and WS Form's own script builds the fields into it in the browser, so
	 * embedding it on the canvas shows an empty box with nothing for any design group to style.
	 * On the published page the script has run by the time anyone sees it, which is why the
	 * shortcode is still the right thing there.
	 *
	 * Unlike Ninja Forms — the other JS-driven styler — WS Form carries no field payload in the
	 * markup its shortcode returns, only a form id, so the definition is read from its own PHP
	 * instead of parsed out of an inline script.
	 *
	 * @since  5.0.1
	 * @access public
	 * @static
	 *
	 * @param array<string, mixed> $attrs List of module attributes.
	 *
	 * @return string The reconstructed preview markup, or '' when no form is selected.
	 */
	public static function squad_form_styler__get_preview_html( array $attrs ): string {
		if ( ! defined( 'WS_FORM_VERSION' ) || '' === ( $attrs['form_id'] ?? '' ) || divi_squad()->forms_element::DEFAULT_FORM_ID === $attrs['form_id'] ) {
			return '';
		}

		$form_id_hash = $attrs['form_id'];
		$form_id_raw  = divi_squad()->memory->get( "form_id_original_$form_id_hash", '' );

		if ( '' === $form_id_raw ) {
			$collection = divi_squad()->forms_element->get_forms_by( 'ws_form', 'id' );

			if ( ! isset( $collection[ $attrs['form_id'] ] ) ) {
				return '';
			}

			$form_id_raw = $collection[ $attrs['form_id'] ];
			divi_squad()->memory->set( "form_id_original_$form_id_hash", $form_id_raw );
			divi_squad()->memory->sync_data();
		}

		$html = WS_Form_Preview::render( (string) $form_id_raw );

		/**
		 * Filters the reconstructed WS Form preview markup.
		 *
		 * @since 5.0.1
		 *
		 * @param string $html    The reconstructed preview markup.
		 * @param string $form_id The form ID.
		 * @param array  $attrs   The form attributes.
		 */
		return (string) apply_filters( 'divi_squad_module_ws_form_preview_html', $html, $form_id_raw, $attrs );
	}
}
