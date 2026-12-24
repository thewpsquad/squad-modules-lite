<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Abstract Module Class (Divi 5 / Block API)
 *
 * Base implementation for all Divi 5 block modules in the DiviSquad Builder.
 * Provides the shared dependency-tree boilerplate: every concrete module only
 * declares its built `module.json` metadata folder and a render callback.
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
if ( ! interface_exists( 'ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface' ) ) {
	return;
}

use DiviSquad\Core\Supports\Polyfills\Str;
use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\IconLibrary\IconFont\Utils as IconFontUtils;
use ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Options\Loop\LoopUtils;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use Throwable;
use function apply_filters;
use function preg_match;
use function preg_replace;

/**
 * Abstract Module class for Divi 5.
 *
 * Implements {@see DependencyInterface} so instances can be added to Divi 5's
 * `DependencyTree`. The tree calls {@see Module::load()}, which schedules
 * {@see Module::register_module()} on `init` to register the block with Divi's
 * module library using the module's `module.json` metadata.
 *
 * @since 3.4.0
 *
 * @see   DependencyInterface
 */
abstract class Module implements DependencyInterface {

	/**
	 * Relative path (from the plugin root) to the built `module.json` metadata folder.
	 *
	 * The folder is produced by the Divi 5 (block) webpack build and lives under
	 * `build/divi-builder-5/modules-json/<module>/`. Concrete modules return the
	 * path with leading and trailing slashes, e.g. `/build/divi-builder-5/modules-json/google-map/`.
	 *
	 * @since 3.4.0
	 *
	 * @return string Relative metadata folder path.
	 */
	abstract protected static function get_metadata_folder_path(): string;

	/**
	 * Render the module's frontend HTML.
	 *
	 * Receives the resolved Divi 5 block attributes and renders the markup that is
	 * output on the frontend. Attributes arrive with dynamic-content tokens already
	 * resolved — see {@see self::resolve_dynamic_attrs()}.
	 *
	 * Divi calls a module with a fifth argument, `array $default_printed_style_attrs`, which
	 * this contract does not carry: adding it would force all 85 implementations to restate
	 * a parameter almost none of them read. A module that wants it overrides
	 * {@see static::render_module()} instead, as {@see Form_Styler} does.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs    Block attributes.
	 * @param string               $content  Inner (child) block content.
	 * @param \WP_Block            $block    Parsed block instance.
	 * @param ModuleElements       $elements Divi 5 ModuleElements helper for rendering/styling.
	 *
	 * @return string Rendered HTML.
	 */
	abstract public static function render_callback( array $attrs, string $content, \WP_Block $block, $elements ): string;

	/**
	 * Absolute path to the folder holding this module's generated `module.json`.
	 *
	 * Split out of {@see static::register_module()} so a module shipped by a *different*
	 * plugin can point at its own build directory without reimplementing registration.
	 * That matters more than it looks: the premium plugin overrode the whole of
	 * `register_module()` for exactly this one line, and in doing so handed Divi its
	 * `render_callback` directly — bypassing the wrapper below, so dynamic-content tokens
	 * were never resolved and no block name was ever recorded, across every module it
	 * ships.
	 *
	 * @since 5.0.0
	 *
	 * @return string
	 */
	protected static function resolve_metadata_folder(): string {
		return divi_squad()->get_path( static::get_metadata_folder_path() );
	}

	/**
	 * Register the module with Divi 5's module library.
	 *
	 * Resolves the absolute metadata folder from the plugin root and passes the
	 * module's render callback to {@see ModuleRegistration::register_module()}.
	 *
	 * @since 3.4.0
	 *
	 * @return void
	 */
	public static function register_module(): void {
		$metadata_folder = static::resolve_metadata_folder();

		$module = static::class;

		$block_type = ModuleRegistration::register_module(
			$metadata_folder,
			array(

				/*
				 * Wrapped rather than passed directly so dynamic content is resolved before
				 * any module sees its attributes. A field marked
				 * `features: { dynamicContent: … }` stores a `$variable({…})$` token, not the
				 * value it stands for. Divi resolves that automatically for markup emitted
				 * through `$elements->render()` — but every module here hand-builds its HTML,
				 * which is the path that has to resolve the token itself. Doing it once at
				 * the boundary is why this is not 101 call sites.
				 */
				'render_callback' => static function ( array $attrs, string $content, \WP_Block $block, $elements, array $default_printed_style_attrs = array() ) use ( $module ): string {
					/**
					 * Fires when a Divi 5 module renders.
					 *
					 * The module stylesheet listens, for modules the head did not know
					 * were coming.
					 *
					 * @since 5.1.1
					 *
					 * @param string $module The module class.
					 */
					do_action( 'divi_squad_divi5_module_rendered', $module );

					return $module::render_module( $attrs, $content, $block, $elements, $default_printed_style_attrs );
				},
			)
		);

		// Remember the registered block name so callbacks that are handed a module name —
		// `divi_conversion_presets_attrs_map`, for one — can tell whether they are being
		// asked about this module without each subclass restating its own name.
		if ( null !== $block_type ) {
			self::$block_names[ static::class ] = $block_type->name;
		}
	}

	/**
	 * Entry point Divi's render callback targets, ahead of {@see static::render_callback()}.
	 *
	 * Exists to hold the two things that are true of every module's render but belong in
	 * neither the registration closure nor 85 separate implementations: dynamic-content
	 * tokens are resolved here, and Divi's fifth argument stops here.
	 *
	 * Divi always calls a module's render callback with five arguments
	 * (`ModuleRegistration::register_module()`), the last being the default printed style
	 * attributes. {@see static::render_callback()} only requires four — widening it would
	 * force every implementation to restate a parameter almost none of them read, because
	 * PHP will not let a subclass drop a parameter its parent declares. A module that does
	 * want the fifth overrides this method and forwards it, as {@see Form_Styler} does.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $attrs                       Block attributes, tokens unresolved.
	 * @param string               $content                     Inner (child) block content.
	 * @param \WP_Block            $block                       Parsed block instance.
	 * @param ModuleElements       $elements                    Divi 5 ModuleElements helper.
	 * @param array<string, mixed> $default_printed_style_attrs Divi's default printed style attributes.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_module( array $attrs, string $content, \WP_Block $block, $elements, array $default_printed_style_attrs = array() ): string {
		return static::render_callback( self::resolve_dynamic_attrs( $attrs ), $content, $block, $elements );
	}

	/**
	 * Registered block name per concrete module class.
	 *
	 * Populated by {@see self::register_module()}; empty when registration was skipped
	 * (a missing `module.json` makes `ModuleRegistration::register_module()` return null).
	 *
	 * @since 5.0.0
	 *
	 * @var array<string, string>
	 */
	private static array $block_names = array();

	/**
	 * The block name this module registered as, e.g. `squad-modules/form-styler-cf7`.
	 *
	 * @since 5.0.0
	 *
	 * @return string Block name, or empty string when the module never registered.
	 */
	public static function get_block_name(): string {
		return self::$block_names[ static::class ] ?? '';
	}

	/**
	 * Load the module.
	 *
	 * Called by Divi 5's `DependencyTree` while it loads its dependencies
	 * (`Modules::initialize()` → `DependencyTree::load_dependencies()`). Divi's own
	 * core modules (e.g. `BlurbModule::load()`) register synchronously here, so we
	 * do the same: the dependency tree is loaded at/after `init` has already fired,
	 * which means deferring registration to the `init` action would miss it entirely
	 * on the frontend (the block would then render nothing). Registering immediately
	 * mirrors Divi core and ensures the render callback is available on both the
	 * Visual Builder and the frontend.
	 *
	 * @since 3.4.0
	 *
	 * @return void
	 */
	public function load(): void {
		static::register_module();
	}

	/**
	 * Resolve a URL from a Divi 5 `divi/upload` (or image) field value.
	 *
	 * Divi 5 stores upload/image field values as an object — e.g.
	 * `array( 'src' => '…', 'id' => '…', 'alt' => '…', 'width' => '…', 'height' => '…' )` —
	 * not as a plain URL string. Render callbacks that treat the value as a string
	 * therefore emit "Array" (and a PHP notice). This helper accepts either shape and
	 * always returns the URL string: the `src` key when given the object, the value
	 * itself when given a string (e.g. a remote URL text field), or an empty string.
	 *
	 * @since 3.4.0
	 *
	 * @param mixed $value Upload field value (object array or string).
	 *
	 * @return string Resolved URL, or empty string when none.
	 */
	protected static function resolve_upload_url( $value ): string {
		if ( is_array( $value ) ) {
			return (string) ( $value['src'] ?? $value['url'] ?? '' );
		}

		return (string) $value;
	}

	/**
	 * Resolve Divi dynamic-content tokens throughout a module's attributes.
	 *
	 * A field declaring `features: { dynamicContent: { type: … } }` in its metadata gets the
	 * dynamic-content picker in the builder, but what it stores is a token — a
	 * `$variable({"type":"content","value":{"name":"post_title",…}})$` string — not the
	 * value it stands for. Divi resolves that on the way out for markup emitted through
	 * `$elements->render()`; markup built by hand has to resolve it, and every module here
	 * builds by hand. Left unresolved, the token renders literally on the page.
	 *
	 * Applied once at the render boundary rather than at each field, so a module cannot
	 * miss a field and no future one has to remember. Non-flagged fields pass through
	 * untouched: `get_processed_dynamic_data()` returns early unless the string actually
	 * contains `$variable(`.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $attrs Block attributes as Divi supplies them.
	 *
	 * @return array<string, mixed> The same attributes with any tokens resolved.
	 */
	protected static function resolve_dynamic_attrs( array $attrs ): array {
		if ( ! class_exists( DynamicData::class ) ) {
			return $attrs;
		}

		return (array) self::resolve_dynamic_value( $attrs, $attrs );
	}

	/**
	 * Walk a value, resolving dynamic-content tokens in any string it contains.
	 *
	 * Resolution goes through `LoopUtils::process_dynamic_content()`, which Divi documents
	 * as the utility modules should call, because a token cannot be resolved without
	 * knowing which post it is being resolved *for*. It reads `__loop_iteration` off the
	 * module's attributes — Divi writes that key when it duplicates a block per loop item —
	 * and resolves against the loop's current object, falling back to `get_the_ID()`
	 * outside a loop.
	 *
	 * Passing nothing is not equivalent. `DynamicData::get_processed_dynamic_data()` keeps a
	 * static cache keyed on the token string alone when it is given neither a post nor a
	 * loop, so the first value resolved would be replayed for every later iteration: an
	 * eight-post loop would print the first post's title eight times. It also only fills in
	 * a token's missing `post_id` when one is supplied.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed                $value Attribute value of any depth.
	 * @param array<string, mixed> $attrs The module's full attributes, for loop context.
	 *
	 * @return mixed The value with tokens resolved.
	 */
	private static function resolve_dynamic_value( $value, array $attrs ) {
		if ( is_array( $value ) ) {
			return array_map(
				static function ( $item ) use ( $attrs ) {
					return self::resolve_dynamic_value( $item, $attrs );
				},
				$value
			);
		}

		// A cheap substring check keeps the common case — a plain string — from calling
		// into Divi for every attribute on every render. Str::contains() rather than the
		// bare function, which is PHP 8.0+ and this plugin supports 7.4.
		if ( ! is_string( $value ) || ! Str::contains( $value, '$variable(' ) ) {
			return $value;
		}

		try {
			if ( class_exists( LoopUtils::class ) ) {
				return LoopUtils::process_dynamic_content( $value, $attrs );
			}

			// Older Divi 5 builds without the loop utility: resolve against the current
			// post, so at least the cache key is per-post rather than per-token.
			$post_id  = get_the_ID();
			$resolved = DynamicData::get_processed_dynamic_data( $value, false !== $post_id ? (int) $post_id : null );

			// A token that resolves to nothing is still resolved; only a null return
			// (nothing to do) means the original should stand.
			return null === $resolved ? $value : $resolved;
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to resolve dynamic content in module attributes' );

			return $value;
		}
	}

	/**
	 * Decode a Divi 5 `divi/icon-picker` attribute value to its Unicode glyph character.
	 *
	 * Divi 5 icon-picker fields store values as an array — e.g.
	 * `array( 'unicode' => 'e001', 'type' => 'divi', 'weight' => '400' )`.
	 * Render callbacks that cast this to `(string)` emit "Array". This helper
	 * uses `IconFontUtils::process_font_icon()` to look up and return the decoded
	 * glyph character, matching the pattern established by `ET\Builder` itself.
	 *
	 * @since 3.4.0
	 *
	 * @param mixed $icon Icon attribute value (expects array with 'unicode' key).
	 *
	 * @return string Decoded glyph character, or empty string on failure.
	 */
	protected static function resolve_icon( $icon ): string {
		if ( ! is_array( $icon ) || array() === $icon ) {
			return '';
		}
		if ( ! class_exists( IconFontUtils::class ) ) {
			return '';
		}
		try {
			$processed = IconFontUtils::process_font_icon( $icon );
		} catch ( Throwable $e ) {
			// Every module's icons come through here, so a throw that is discarded rather
			// than logged means icons disappear site-wide with nothing to trace it by.
			divi_squad()->log_error( $e, 'Failed to decode a Divi 5 icon-picker value' );

			return '';
		}
		return is_string( $processed ) ? $processed : '';
	}

	/**
	 * Sanitize a CSS background / color value.
	 *
	 * Strips characters that could break out of a CSS declaration context
	 * ({}, ;, <, >, ", ', \). Safe to use inside `<style>` blocks and
	 * inline `style=""` attributes.
	 *
	 * @since 3.4.7
	 *
	 * @param string $value Raw value from block attrs.
	 *
	 * @return string Sanitized value, or empty string.
	 */
	protected static function sanitize_css_background( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		return (string) preg_replace( '/[{};<>"\'\\\\]/', '', $value );
	}

	/**
	 * Sanitize a CSS length value.
	 *
	 * Accepts only values matching `<number><unit>` (e.g. `10px`, `1.5rem`,
	 * `50%`). Returns $fallback when the value does not match, defaulting to
	 * an empty string so callers can detect and substitute a hardcoded default.
	 *
	 * @since 3.4.7
	 *
	 * @param string $value    Raw value from block attrs.
	 * @param string $fallback Returned when $value is invalid (default '').
	 *
	 * @return string Validated length string or $fallback.
	 */
	protected static function sanitize_css_length( string $value, string $fallback = '' ): string {
		$value = trim( $value );
		if ( 1 === preg_match( '/^\d+(\.\d+)?(px|em|rem|%|vh|vw|vmin|vmax|ch|ex|cm|mm|pt|pc)$/', $value ) ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * How an icon hidden until hover is tucked away, and where it comes back to.
	 *
	 * The classic builder reveals a button icon by fading it in and, at the same moment,
	 * releasing a negative margin that had been holding it out of the layout. The margin is
	 * the effect rather than a detail of it: how wide it is decides how far the icon travels,
	 * and which sides carry it decide whether the text travels too.
	 *
	 * Two mappings, because the classic builder offers a choice. By default the margin is
	 * negative on the icon's own side alone, so the button is narrower while the icon is
	 * hidden and revealing it widens the button and shifts the text across. With "move icon
	 * only" the same negative margin is balanced by a positive one opposite it, so the width
	 * never changes and the icon is the only thing that moves.
	 *
	 * The distance is the icon's own size plus four pixels of breathing room — the classic
	 * builder's arithmetic, kept exactly, because a page converted from Divi 4 has to animate
	 * the same way rather than merely animate.
	 *
	 * Placement arrives spelled either way: `row` / `row-reverse` as a flex direction, or
	 * `left` / `right` as a position. Both are accepted, since which one a module stores is
	 * a decision made per module and not worth reaching back into.
	 *
	 * @since 5.0.0
	 *
	 * @param string $placement The icon's placement, in either spelling.
	 * @param string $size      The icon's size, with or without a unit.
	 * @param bool   $icon_only Whether the text should stay put while the icon moves.
	 * @param int    $fallback  The size to assume when none is set.
	 *
	 * @return string The resting declarations for the icon's wrapper.
	 */
	protected static function icon_reveal_declarations( string $placement, string $size, bool $icon_only = false, int $fallback = 40 ): string {
		$size     = trim( $size );
		$distance = ( '' === $size ? $fallback : (int) $size ) + 4;

		$maps = $icon_only
			? array(
				'inherit'     => '0 0 0 0',
				'column'      => "{$distance}px 0 -{$distance}px 0",
				'row'         => "0 -{$distance}px 0 {$distance}px",
				'row-reverse' => "0 {$distance}px 0 -{$distance}px",
			)
			: array(
				'inherit'     => '0 0 0 0',
				'column'      => "0 0 -{$distance}px 0",
				'row'         => "0 -{$distance}px 0 0",
				'row-reverse' => "0 0 0 -{$distance}px",
			);

		$aliases   = array(
			'right' => 'row',
			'left'  => 'row-reverse',
		);
		$placement = $aliases[ $placement ] ?? $placement;

		$margin = $maps[ $placement ] ?? $maps['row'];

		return "margin:{$margin};opacity:0;";
	}

	/**
	 * What a revealed icon looks like once the button is hovered.
	 *
	 * `!important` on the margin because the resting margin is written for the same element,
	 * and a hover rule of equal specificity would lose to it on source order alone. The
	 * classic builder writes it the same way, for the same reason.
	 *
	 * @since 5.0.0
	 *
	 * @return string The hover declarations for the icon's wrapper.
	 */
	protected static function icon_reveal_hover_declarations(): string {
		return 'opacity:1;margin:0 0 0 0 !important;';
	}

	/**
	 * Style every design group the module declares, beyond the ones it styles itself.
	 *
	 * A group in `module.json` is only half the work: it puts the fields in the Design tab,
	 * and something still has to call `ModuleElements::style()` for it or the fields sit
	 * there doing nothing. Nothing enforced the second half, so twelve modules declared
	 * nineteen groups between them and rendered only `module` — a colour set on a timeline's
	 * track, a testimonial's container or a chat button's panel reached the page as no CSS at
	 * all. It looked correct in the builder, which draws its own preview.
	 *
	 * Restating the list per module is what let them drift, so it is read from the registered
	 * block: the same metadata that put the fields in the panel decides what gets rendered,
	 * and the two cannot disagree again. Groups a module styles itself — usually `module`,
	 * with its own `styleProps` — are passed in and skipped here rather than emitted twice.
	 *
	 * Content-only groups are harmless to include: with no decoration settings Divi generates
	 * nothing for them, so listing exceptions per module would be another list to drift.
	 *
	 * @since 5.0.0
	 *
	 * @param ModuleElements     $elements Module elements instance.
	 * @param array<int, string> $handled  Groups the caller has already styled.
	 *
	 * @return array<int, array<string, mixed>|string|null> Rendered styles, as
	 *                                                      `ModuleElements::style()` returns them.
	 */
	protected static function squad_get_group_styles( ModuleElements $elements, array $handled = array( 'module' ) ): array {
		$block_name = static::get_block_name();
		$block_type = '' !== $block_name ? \WP_Block_Type_Registry::get_instance()->get_registered( $block_name ) : null;
		$attributes = null !== $block_type ? (array) ( get_object_vars( $block_type )['attributes'] ?? array() ) : array();

		$skip = array_merge(
			$handled,
			array(
				// Rendered by `CssStyle::style()`, with the module's own order class.
				'css',
				// WordPress' own block attributes, not design groups.
				'lock',
				'metadata',
				'className',
				'style',
			)
		);

		$groups = array_values( array_diff( array_keys( $attributes ), $skip ) );

		/**
		 * Filter the design groups a module emits CSS for.
		 *
		 * @since 5.0.0
		 *
		 * @param array<int, string> $groups     Attribute names.
		 * @param string             $block_name The module's block name.
		 */
		$groups = (array) apply_filters( 'divi_squad_module_style_groups', $groups, $block_name );

		$styles = array();

		foreach ( $groups as $attr_name ) {
			$styles[] = $elements->style( array( 'attrName' => (string) $attr_name ) );
		}

		return $styles;
	}
}
