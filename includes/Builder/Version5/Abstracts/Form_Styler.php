<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Abstract Form Styler Module (Divi 5 / Block API).
 *
 * Shared base for the native Divi 5 form-styler modules (Contact Form 7, WP Forms,
 * Gravity Forms, Ninja Forms, Fluent Forms, Forminator, Formidable, SureForms and Everest
 * Forms). Concrete modules only declare their form type, plugin-active check, the
 * embedded-form HTML, and their per-plugin CSS
 * selector map; this base provides the common render flow, form-id resolution, and the
 * style generation that drives full Divi 4 styling parity through Divi 5's style engine.
 *
 * Styling is declarative: each module's `module.json` defines a style group per target
 * (form wrapper, fields, labels, placeholder, checkbox/radio, submit button, error and
 * success messages, plus optional form title/description) whose `selector` points at the
 * embedded form's markup and whose decoration settings (background, border, font, spacing,
 * box-shadow) Divi renders automatically. {@see self::module_styles()} simply emits each
 * present group through `$elements->style()`.
 *
 * @since   3.4.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Abstracts;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

// Bail when the Divi 5 framework is not present (e.g. running under Divi 4).
if ( ! class_exists( 'ET\Builder\Packages\Module\Module' ) ) {
	return;
}

use DiviSquad\Core\Supports\Polyfills\Str;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;
use WP_Block_Type_Registry;
use function add_filter;
use function do_action;
use function esc_html__;
use function et_core_is_fb_enabled;

/**
 * Abstract Form Styler module class for Divi 5.
 *
 * @since 3.4.0
 */
abstract class Form_Styler extends Module {

	/**
	 * The Squad forms-element type key for the concrete module (e.g. `cf7`).
	 *
	 * Used to resolve the selected form id and to look the form up via
	 * {@see \DiviSquad\Builder\Utils\Elements\Forms::get_forms_by()}.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	abstract protected static function get_form_type(): string;

	/**
	 * Whether the third-party form plugin this module styles is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	abstract protected static function is_form_plugin_active(): bool;

	/**
	 * Render the embedded third-party form's HTML for the given (raw) form id.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw form id resolved from the picker value.
	 * @param array<string, mixed> $inner   The module's form-group inner-content values.
	 *
	 * @return string
	 */
	abstract protected static function get_form_html( string $form_id, array $inner ): string;

	/**
	 * The style group attribute names (beyond `module`) this module emits.
	 *
	 * Read from the registered block rather than listed here. Each design group is already
	 * declared in `module.json` with the selector it targets, and a list kept beside that
	 * one only had to be forgotten once for a group to appear in the builder and do nothing
	 * on the page. It was: this returned eight names while Gravity Forms declared thirty-one
	 * groups, so twenty-two of them — section breaks, list fields, the required marker, the
	 * page-step and progress-bar controls, every button but submit — emitted no CSS at all,
	 * on every styler.
	 *
	 * Three attributes are not style groups: `module` renders separately with its own style
	 * props, `forms` is the content group naming which form to embed, and `css` is handled
	 * by `CssStyle::style()`.
	 *
	 * @since 3.4.0
	 *
	 * @return array<int, string>
	 */
	protected static function get_style_group_attr_names(): array {
		$block_name = static::get_block_name();
		$block_type = '' !== $block_name ? WP_Block_Type_Registry::get_instance()->get_registered( $block_name ) : null;
		$attributes = null !== $block_type ? (array) ( get_object_vars( $block_type )['attributes'] ?? array() ) : array();

		$groups = array_values(
			array_diff(
				array_keys( $attributes ),
				array(
					// Rendered separately, with its own style props.
					'module',
					// Content, not a style group: which form to embed and what to show.
					'forms',
					// Handled by `CssStyle::style()`.
					'css',
				)
			)
		);

		/**
		 * Filter the style groups a form styler emits CSS for.
		 *
		 * @since 5.0.0
		 *
		 * @param array<int, string> $groups     Attribute names.
		 * @param string             $block_name The module's block name.
		 */
		return (array) apply_filters( 'divi_squad_form_styler_style_groups', $groups, $block_name );
	}

	/**
	 * Register the module, then the preset-conversion filter.
	 *
	 * Divi core adds `divi_conversion_presets_attrs_map` in each module's `load()`
	 * ({@see \ET\Builder\Packages\ModuleLibrary\GravityForms\GravityFormsModule::load()}),
	 * and does so before the plugin-active guard so a layout still converts on a site where
	 * the styled form plugin is absent. Registration order does not matter here — the filter
	 * fires during conversion, long after load — but the filter must be added unconditionally
	 * for the same reason.
	 *
	 * @since 5.0.0
	 *
	 * @return void
	 */
	public function load(): void {
		parent::load();

		add_filter( 'divi_conversion_presets_attrs_map', array( static::class, 'preset_attrs_map' ), 10, 2 );
	}

	/**
	 * Custom CSS fields declared by this module's metadata.
	 *
	 * Mirrors Divi core, which reads them straight back off the registered block type
	 * rather than restating them in PHP.
	 *
	 * @since 5.0.0
	 *
	 * @return array<string, mixed>
	 */
	public static function custom_css(): array {
		$block_name = static::get_block_name();

		if ( '' === $block_name ) {
			return array();
		}

		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

		if ( null === $block_type ) {
			return array();
		}

		// `customCssFields` is added to the block type by Divi's registration, so it is not
		// declared on WP_Block_Type. Read it off the object's own properties rather than
		// accessing an undeclared one.
		$fields = get_object_vars( $block_type )['customCssFields'] ?? array();

		return is_array( $fields ) ? $fields : array();
	}

	/**
	 * Attribute names in this module that render a button element.
	 *
	 * Each one carries a `decoration.button` group, which is what produces the duplicated
	 * preset subtree {@see self::preset_attrs_map()} removes. Gravity Forms overrides this
	 * with its four extra buttons; every other styler has only the submit button.
	 *
	 * @since 5.0.0
	 *
	 * @return array<int, string>
	 */
	protected static function get_button_attr_names(): array {
		return array( 'submitButton' );
	}

	/**
	 * Drop preset-map entries the PHP parser duplicates for button elements.
	 *
	 * Divi's PHP preset parser expands an explicitly nested `divi/button` component a second
	 * time under `{element}.decoration.button.*`, while the TypeScript parser keeps only the
	 * element's own background/border/font/sizing/spacing groups. Left in, the two disagree
	 * and a converted preset applies button styling twice. Divi core strips exactly this
	 * subtree, plus one generic line-height artifact, for every button element on its own
	 * Gravity Forms module; the form stylers declare the same `decoration.button` groups and
	 * so inherit the same artifact.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $attrs_map   Preset attrs map.
	 * @param string               $module_name Module the map is being built for.
	 *
	 * @return array<string, mixed>
	 */
	public static function preset_attrs_map( array $attrs_map, string $module_name ): array {
		$block_name = static::get_block_name();

		if ( '' === $block_name || $block_name !== $module_name ) {
			return $attrs_map;
		}

		foreach ( array_keys( $attrs_map ) as $key ) {
			if ( ! is_string( $key ) || '' === $key ) {
				continue;
			}

			foreach ( static::get_button_attr_names() as $button_attr_name ) {
				$is_nested_button_entry = Str::starts_with( $key, "{$button_attr_name}.decoration.button." );
				$is_generic_line_height = "{$button_attr_name}.decoration.font.font__lineHeight" === $key;

				if ( $is_nested_button_entry || $is_generic_line_height ) {
					unset( $attrs_map[ $key ] );
					break;
				}
			}
		}

		return $attrs_map;
	}

	/**
	 * Render the embedded form for the Visual Builder preview.
	 *
	 * The builder cannot produce this markup itself — it comes from the form plugin's own
	 * PHP — so `edit.tsx` asks the server for it through the form styler preview route.
	 * Divi core does the same for every module in this position, e.g.
	 * {@see \ET\Builder\Packages\ModuleLibrary\GravityForms\GravityFormsController::render_form_preview()}.
	 *
	 * Returns an empty string rather than throwing when the plugin is inactive or the form
	 * is unresolvable, so the builder falls back to its placeholder.
	 *
	 * @since 5.0.0
	 *
	 * @param string               $picker_value The stored form picker value.
	 * @param array<string, mixed> $inner        Optional form-group inner-content values.
	 *
	 * @return string Rendered form markup, or empty string.
	 */
	public static function render_preview( string $picker_value, array $inner = array() ): string {
		try {
			if ( ! static::is_form_plugin_active() ) {
				return '';
			}

			$form_id = static::resolve_form_id( $picker_value );

			if ( '' === $form_id ) {
				return '';
			}

			// The preview arrives over REST, not through the block render, so nothing has
			// passed these attributes through {@see Module::render_module()} and their
			// dynamic-content tokens are still raw. Resolving here keeps the preview showing
			// what the frontend will. The picker value is deliberately left alone: it is a
			// form id, not display copy, and the route sanitizes it before we ever see it.
			$html = static::get_form_html( $form_id, static::resolve_dynamic_attrs( $inner ) );

			// Keep the frontend's asset behaviour: a form rendered here still needs the
			// styled plugin's stylesheet, and the builder loads it off the same action.
			do_action( 'divi_squad_form_styler_rendered', static::get_form_type(), $form_id );

			return $html;
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, sprintf( 'Failed to render %s form preview', static::get_form_type() ) );

			return '';
		}
	}

	/**
	 * Resolve the raw form id from the picker value.
	 *
	 * The picker stores the forms-element key (which may be a hashed key, matching the
	 * Divi 4 form styler); this maps it back to the raw id the plugin's embed expects.
	 *
	 * @since 3.4.0
	 *
	 * @param string $picker_value The stored form picker value.
	 *
	 * @return string Raw form id, or empty string when unresolved.
	 */
	protected static function resolve_form_id( string $picker_value ): string {
		// Empty, or the "Select a form" placeholder sentinel (which the picker seeds
		// as its default value), means no form is chosen — matches the Divi 4 guard.
		if ( '' === $picker_value || \DiviSquad\Builder\Utils\Elements\Forms::DEFAULT_FORM_ID === $picker_value ) {
			return '';
		}

		try {
			$map = (array) divi_squad()->forms_element->get_forms_by( static::get_form_type(), 'id' );

			if ( isset( $map[ $picker_value ] ) ) {
				return (string) $map[ $picker_value ];
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, sprintf( 'Failed to resolve %s form id', static::get_form_type() ) );
		}

		// The picker value may already be the raw id.
		return $picker_value;
	}

	/**
	 * Return the root CSS classname for this form styler module.
	 *
	 * Concrete modules override this to return their specific `disq_form_styler_*` slug
	 * so that SCSS rules scoped under that class are applied to the module wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return '';
	}

	/**
	 * Add the module classnames.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Classnames arguments.
	 *
	 * @return void
	 */
	public static function module_classnames( array $args ): void {
		$root = static::get_root_classname();
		if ( '' !== $root ) {
			$args['classnamesInstance']->add( $root );
		}
		$args['classnamesInstance']->add(
			ElementClassnames::classnames(
				array(
					'attrs' => $args['attrs']['module']['decoration'] ?? array(),
				)
			)
		);
	}

	/**
	 * Assign the module's frontend script data.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Script data arguments.
	 *
	 * @return void
	 */
	public static function module_script_data( array $args ): void {
		$args['elements']->script_data(
			array(
				'attrName' => 'module',
			)
		);
	}

	/**
	 * Register the module style declarations.
	 *
	 * Emits the standard module styles plus one style block per form style group declared
	 * by {@see self::get_style_group_attr_names()}. Each group's CSS (background, border,
	 * font, spacing, box-shadow) is generated by Divi from the group's `module.json`
	 * decoration settings and `selector`.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Style arguments provided by Divi.
	 *
	 * @return void
	 */
	public static function module_styles( array $args ): void {
		$attrs    = $args['attrs'] ?? array();
		$elements = $args['elements'];
		$settings = $args['settings'] ?? array();

		$styles = array(
			// Module.
			$elements->style(
				array(
					'attrName'   => 'module',
					'styleProps' => array(
						'disabledOn' => array(
							'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
						),
					),
				)
			),
		);

		// Each form style group (only those present in attrs render any CSS).
		foreach ( static::get_style_group_attr_names() as $attr_name ) {
			$styles[] = $elements->style( array( 'attrName' => $attr_name ) );
		}

		// A styler's own declarations, for anything Divi has no decoration for — see
		// `Gravity_Forms`, which writes the form plugin's grid-gap custom properties.
		foreach ( static::get_additional_styles( $args ) as $additional ) {
			$styles[] = $additional;
		}

		// Module - Custom CSS.
		$styles[] = CssStyle::style(
			array(
				'selector' => $args['orderClass'],
				'attr'     => $attrs['css'] ?? array(),
			)
		);

		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => $styles,
			)
		);
	}

	/**
	 * Style declarations a styler adds beyond its declared groups.
	 *
	 * The groups above cover everything Divi has a decoration for — background, border,
	 * font, spacing, box-shadow. A form plugin that drives its own layout from CSS custom
	 * properties needs something Divi cannot express that way, and this is where a styler
	 * says so. Empty for most of them.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args The style arguments Divi passed.
	 *
	 * @return array<int, mixed> Extra style entries, in the shape `$elements->style()` returns.
	 */
	protected static function get_additional_styles( array $args ): array {
		return static::get_checkbox_radio_styles( $args );
	}

	/**
	 * The colour a checkbox or radio is drawn in.
	 *
	 * Browsers paint these two controls themselves and ignore most of what CSS says about them.
	 * `accent-color` is the one property they honour, and Divi has no decoration that emits it —
	 * so every styler offered the classic builder's Checkbox and Radio colour and none of them
	 * could apply it.
	 *
	 * This lives in the base because the selector needs no knowledge of the form plugin's
	 * markup: a checkbox is `input[type="checkbox"]` in all eleven, which is how the classic
	 * builder's own base finds them too.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args The style arguments Divi passed.
	 *
	 * @return array<int, mixed> One declaration, or none when no colour is set.
	 */
	protected static function get_checkbox_radio_styles( array $args ): array {
		$attrs   = (array) ( $args['attrs'] ?? array() );
		$content = $attrs['checkboxRadio']['innerContent'] ?? array();

		if ( array() === (array) $content ) {
			return array();
		}

		$elements = $args['elements'];

		return array(
			$elements->style(
				array(
					'attrName'   => 'checkboxRadio',
					'styleProps' => array(
						'advancedStyles' => array(
							array(
								'componentName' => 'divi/common',
								'props'         => array(
									'selector'            => "{$args['orderClass']} input[type=\"checkbox\"], {$args['orderClass']} input[type=\"radio\"]",
									'attr'                => $content,
									'declarationFunction' => static function ( $params ) {
										$value  = (array) ( $params['attrValue'] ?? array() );
										$colour = static::sanitize_accent_colour( (string) ( $value['accentColor'] ?? '' ) );

										return '' === $colour ? '' : "accent-color:{$colour};";
									},
								),
							),
						),
					),
				)
			),
		);
	}

	/**
	 * A colour, or an empty string.
	 *
	 * Checked for one of the shapes a colour field legitimately produces rather than scrubbed of
	 * the characters that would break out of a declaration — scrubbing leaves
	 * `red; position: fixed` as something that still looks almost like a colour.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string
	 */
	protected static function sanitize_accent_colour( string $value ): string {
		$raw = trim( $value );

		if ( '' === $raw || 1 === preg_match( '/[;{}:]/', $raw ) ) {
			return '';
		}

		$shapes = array(
			'/^#[0-9a-fA-F]{3,8}$/',
			'/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)$/i',
			'/^[a-zA-Z]+$/',
		);

		foreach ( $shapes as $shape ) {
			if ( 1 === preg_match( $shape, $raw ) ) {
				return $raw;
			}
		}

		return '';
	}

	/**
	 * Forward Divi's default printed style attributes, which the stylers do read.
	 *
	 * The base drops the fifth argument because almost no module wants it; these do — the
	 * styler passes it to Divi's style registration so its defaults are not printed twice.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $attrs                       Block attributes, tokens unresolved.
	 * @param string               $content                     Inner (child) block content.
	 * @param WP_Block             $block                       Parsed block instance.
	 * @param ModuleElements       $elements                    Divi 5 ModuleElements helper.
	 * @param array<string, mixed> $default_printed_style_attrs Divi's default printed style attributes.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_module( array $attrs, string $content, WP_Block $block, $elements, array $default_printed_style_attrs = array() ): string {
		return static::render_callback(
			self::resolve_dynamic_attrs( $attrs ),
			$content,
			$block,
			$elements,
			$default_printed_style_attrs
		);
	}

	/**
	 * Render callback for a form-styler module.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs                       Block attributes.
	 * @param string               $content                     Inner content.
	 * @param WP_Block             $block                       Parsed block instance.
	 * @param ModuleElements       $elements                    ModuleElements instance.
	 * @param array<string, mixed> $default_printed_style_attrs Divi's default printed style attributes.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements, array $default_printed_style_attrs = array() ): string {
		try {
			$is_vb = function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled();

			// Bail with a builder notice when the form plugin is not active.
			if ( ! static::is_form_plugin_active() ) {
				return $is_vb
					? static::render_notice( esc_html__( 'The required form plugin is not active.', 'squad-modules-for-divi' ) )
					: '';
			}

			$inner        = $attrs['forms']['innerContent']['desktop']['value'] ?? array();
			$picker_value = (string) ( $inner['formId'] ?? '' );
			$form_id      = static::resolve_form_id( $picker_value );

			if ( '' === $form_id ) {
				return $is_vb
					? static::render_notice( esc_html__( 'Please select a form to display.', 'squad-modules-for-divi' ) )
					: '';
			}

			/*
			 * The AJAX toggle lives in `forms.advanced` (matching Divi core's
			 * `gravityForm.advanced.useAjax`), but modules read it from `$inner`. Merge
			 * the advanced values in so `get_form_html()` keeps working unchanged.
			 */
			$advanced = $attrs['forms']['advanced']['desktop']['value'] ?? array();
			$inner    = array_merge( $inner, is_array( $advanced ) ? $advanced : array() );

			$form_html = static::get_form_html( $form_id, $inner );

			/**
			 * Fires when a form-styler module has rendered a form.
			 *
			 * The styled plugin's own stylesheet is enqueued off this, because a form embedded
			 * from inside a render callback is invisible to the content scans form plugins use
			 * to decide what to load.
			 *
			 * @since 5.0.0
			 *
			 * @param string $form_type Squad forms-element type key, e.g. `cf7`.
			 * @param string $form_id   The rendered form's raw id.
			 */
			do_action( 'divi_squad_form_styler_rendered', static::get_form_type(), $form_id );

			if ( '' === $form_html ) {
				return $is_vb
					? static::render_notice( esc_html__( 'The selected form could not be rendered.', 'squad-modules-for-divi' ) )
					: '';
			}

			/*
			 * Visual Builder only: the two preview toggles render the form plugin's real
			 * validation and confirmation markup so those style groups can be styled
			 * against authentic markup — mirroring Divi core's
			 * `showValidationMessagesPreview` / `showConfirmationMessagePreview` controls
			 * on `divi/gravity-forms`. They live in `forms.advanced` (same placement Divi
			 * uses for its `gravityForm.advanced` toggles).
			 */
			if ( $is_vb ) {
				if ( 'on' === ( $advanced['showValidationMessagesPreview'] ?? 'off' ) ) {
					$form_html .= static::render_preview_validation_messages();
				}

				if ( 'on' === ( $advanced['showConfirmationMessagePreview'] ?? 'off' ) ) {
					$form_html .= static::render_preview_confirmation_message();
				}
			}

			$style_components = $elements instanceof ModuleElements
				? (string) $elements->style_components( array( 'attrName' => 'module' ) )
				: '';

			/*
			 * Wrap the embedded form in `et_pb_module_inner`, matching Divi core's
			 * `divi/gravity-forms` module (GravityFormsModule.php render_callback). The
			 * framework supplies `position: relative` on this wrapper, which keeps the form
			 * above the absolutely-positioned background layers (parallax / pattern / mask)
			 * that `style_components` renders before it.
			 */
			$form_html = sprintf(
				'<div class="et_pb_module_inner">%s</div>',
				$form_html
			);

			$parent = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );

			return DiviModule::render(
				array(
					// FE only.
					'orderIndex'               => $block->parsed_block['orderIndex'],
					'storeInstance'            => $block->parsed_block['storeInstance'],

					// VB equivalent.
					'attrs'                    => $attrs,
					'elements'                 => $elements,
					'defaultPrintedStyleAttrs' => $default_printed_style_attrs,
					'id'                       => $block->parsed_block['id'],
					'name'                     => $block->block_type->name,
					'moduleCategory'           => $block->block_type->category,
					'classnamesFunction'       => array( static::class, 'module_classnames' ),
					'stylesComponent'          => array( static::class, 'module_styles' ),
					'scriptDataComponent'      => array( static::class, 'module_script_data' ),
					'parentAttrs'              => $parent->attrs ?? array(),
					'parentId'                 => $parent->id ?? '',
					'parentName'               => $parent->blockName ?? '', // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- WP_Block_Parser_Block uses camelCase.
					'children'                 => $style_components . $form_html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, sprintf( 'Failed to render Divi 5 %s form styler module', static::get_form_type() ) );

			/*
			 * Returning an empty string on the frontend keeps a broken form from taking the
			 * page down, but doing the same in the builder hid the failure completely — the
			 * module simply vanished with the reason buried in the error log. Surface it
			 * where someone is looking at it.
			 */
			return ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() )
				? static::render_notice( esc_html__( 'This form could not be rendered. See the Squad error log for details.', 'squad-modules-for-divi' ) )
				: '';
		}
	}

	/**
	 * Render a builder notice block.
	 *
	 * @since 3.4.0
	 *
	 * @param string $message The message to show.
	 *
	 * @return string
	 */
	protected static function render_notice( string $message ): string {
		return sprintf(
			'<div class="squad-notice squad-form-styler-notice">%s</div>',
			esc_html( $message )
		);
	}

	/**
	 * Render the plugin's validation (error) preview markup for the VB.
	 *
	 * Emits the plugin's actual validation/error message markup so the validation style
	 * group applies to real markup in the builder preview. Concrete modules override this
	 * with their plugin's markup; the default returns nothing.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup, or empty string.
	 */
	protected static function render_preview_validation_messages(): string {
		return '';
	}

	/**
	 * Render the plugin's confirmation (success) preview markup for the VB.
	 *
	 * Emits the plugin's actual confirmation/success message markup so the success style
	 * group applies to real markup in the builder preview. Concrete modules override this
	 * with their plugin's markup; the default returns nothing.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup, or empty string.
	 */
	protected static function render_preview_confirmation_message(): string {
		return '';
	}
}
