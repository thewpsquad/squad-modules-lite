<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Module Assets Manager
 *
 * Handles registration and enqueuing of module-specific assets using the unified asset system.
 *
 * @since   3.3.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Core\Assets as Assets_Manager;
use DiviSquad\Core\Contracts\Hookable;
use DiviSquad\Utils\Divi as DiviUtil;
use Throwable;
use WP_Post;

/**
 * Module Assets Manager
 *
 * @since 3.3.0
 */
class Assets implements Hookable {
	/**
	 * Initialize the modules asset manager
	 */
	public function __construct() {
		$this->register_hooks();
	}

	/**
	 * Initialize hooks
	 */
	public function register_hooks(): void {
		// Register assets.
		add_action( 'divi_squad_register_frontend_assets', array( $this, 'register' ) );
		add_action( 'divi_squad_enqueue_frontend_assets', array( $this, 'enqueue' ) );

		// Register Divi Builder assets.
		add_action( 'divi_squad_enqueue_frontend_assets', array( $this, 'enqueue_builder' ) );

		// Enqueue Divi 5 (block) module library bundle in the Visual Builder.
		add_action( 'divi_visual_builder_assets_after_enqueue_scripts', array( $this, 'enqueue_builder_5_scripts' ) );

		// A form-styler module rendered, so the styled plugin's own stylesheet is needed.
		add_action( 'divi_squad_form_styler_rendered', array( $this, 'enqueue_form_plugin_styles' ) );

		// A module rendered somewhere the head could not see it coming.
		add_action( 'divi_squad_divi5_module_rendered', array( $this, 'enqueue_builder_5_styles' ) );
		add_filter( 'et_module_shortcode_output', array( $this, 'enqueue_builder_5_styles_for_divi4_module' ), 10, 2 );
	}

	/**
	 * Enqueue one form plugin's stylesheet because a styler module just rendered its form.
	 *
	 * The styles below were previously reachable only through {@see self::enqueue_builder()},
	 * which returns early outside the Visual Builder — so on the frontend nothing here ever
	 * ran and a styled form arrived with the plugin's own CSS missing. Form plugins commonly
	 * decide what to enqueue by scanning post content for their shortcode, and that scan finds
	 * nothing: the shortcode is synthesised inside the module's render callback, long after
	 * `wp_enqueue_scripts`. Divi core solves the same problem for its own Gravity Forms module
	 * with an IntegrationAssetsProvider that scans block content up front.
	 *
	 * Enqueuing during render is late for the document head, but WordPress prints styles
	 * enqueued after `wp_head` in the footer, so they still reach the page.
	 *
	 * Scripts are deliberately not covered: none of the routines below enqueue any, so this
	 * restores exactly the stylesheets the Visual Builder already loads and nothing more.
	 *
	 * @since 5.0.0
	 *
	 * @param string $form_type Squad forms-element type key, e.g. `cf7`, `gravity_forms`.
	 *
	 * @return void
	 */
	public function enqueue_form_plugin_styles( string $form_type ): void {
		static $done = array();

		if ( isset( $done[ $form_type ] ) ) {
			return;
		}

		$done[ $form_type ] = true;

		try {
			switch ( $form_type ) {
				case 'cf7':
					$this->enqueue_cf7_styles();
					break;
				case 'wpforms':
					$this->enqueue_wpforms_styles();
					break;
				case 'gravity_forms':
					$this->enqueue_gravity_styles();
					break;
				case 'ninja_forms':
					$this->register_ninja_styles();
					break;
				case 'fluent_forms':
					$this->register_fluent_styles();
					break;
				case 'forminator':
					$this->register_forminator_styles();
					break;
				case 'formidable':
					$this->register_formidable_styles();
					break;
				case 'sureforms':
					$this->register_sureforms_styles();
					break;
				case 'everest_forms':
					$this->register_everest_forms_styles();
					break;
				case 'happyforms':
					$this->register_happyforms_styles();
					break;
				case 'weforms':
					$this->register_weforms_styles();
					break;
				case 'ws_form':
					$this->register_ws_form_styles();
					break;
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, sprintf( 'Failed to enqueue %s styles on the frontend', $form_type ) );
		}
	}

	/**
	 * Enqueue the Divi 5 module-library bundle in the Visual Builder.
	 *
	 * Runs on Divi 5's `divi_visual_builder_assets_after_enqueue_scripts` action so the
	 * bundle loads after Divi's own module-library packages. The bundle registers Squad
	 * module icons (and, from Phase 1 onward, the modules themselves) with Divi's library
	 * via WordPress hooks. Dependencies and version come from the generated asset manifest.
	 *
	 * @since 3.4.0
	 *
	 * @return void
	 */
	public function enqueue_builder_5_scripts(): void {
		try {
			$bundle_path = divi_squad()->get_path( '/build/divi-builder-5/scripts/bundle.js' );
			$asset_path  = divi_squad()->get_path( '/build/divi-builder-5/scripts/bundle.asset.php' );

			if ( ! file_exists( $bundle_path ) || ! file_exists( $asset_path ) ) {
				return;
			}

			/**
			 * Asset manifest produced by the Divi 5 (block) build.
			 *
			 * @var array{dependencies: array<string>, version: string} $asset
			 */
			$asset = require $asset_path;

			$dependencies = array_merge(
				$asset['dependencies'] ?? array(),
				array( 'divi-module-library' )
			);

			wp_enqueue_script(
				'squad-builder-5-modules',
				divi_squad()->get_url( '/build/divi-builder-5/scripts/bundle.js' ),
				$dependencies,
				$asset['version'] ?? divi_squad()->get_version(),
				true
			);

			// Module styles for the Visual Builder.
			$this->enqueue_builder_5_styles();

			/**
			 * Fires after the Divi 5 module library bundle is enqueued.
			 *
			 * @since 3.4.0
			 */
			do_action( 'divi_squad_builder_5_scripts_enqueued' );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Divi 5 module library bundle' );
		}
	}

	/**
	 * Enqueue the Divi 5 module library stylesheet.
	 *
	 * The Divi 5 (block) build compiles each module's static SCSS into a single
	 * `styles/vb-bundle.css`. The Visual Builder always loads it. The frontend loads
	 * it only where a module is — see {@see self::request_has_divi5_modules()} for the
	 * head, and the render hooks registered above for everything the head cannot see,
	 * which WordPress then prints in the footer.
	 *
	 * @since 3.4.0
	 *
	 * @return void
	 */
	public function enqueue_builder_5_styles(): void {
		try {
			if ( wp_style_is( 'squad-builder-5-modules', 'enqueued' ) ) {
				return;
			}

			$style_path = divi_squad()->get_path( '/build/divi-builder-5/styles/vb-bundle.css' );

			if ( ! file_exists( $style_path ) ) {
				return;
			}

			wp_enqueue_style(
				'squad-builder-5-modules',
				divi_squad()->get_url( '/build/divi-builder-5/styles/vb-bundle.css' ),
				array(),
				(string) filemtime( $style_path )
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Divi 5 module library styles' );
		}
	}

	/**
	 * Load the module stylesheet for a Divi 4 module as it renders.
	 *
	 * Divi 4 modules need it too, whatever its name suggests. The Divi 5 modules share
	 * their `disq_*` classes, and about a thousand rules in it target those classes with
	 * nothing equivalent in the Divi 4 build — the divider, the charts, the post grid,
	 * every form styler. While it loaded on every page nobody could tell; once it
	 * became conditional, a Divi 4 module somewhere the head cannot see would have lost
	 * them.
	 *
	 * @since 5.1.1
	 *
	 * @param mixed  $output      The module's rendered output, passed through untouched.
	 * @param string $render_slug The module's shortcode slug.
	 *
	 * @return mixed
	 */
	public function enqueue_builder_5_styles_for_divi4_module( $output, $render_slug = '' ) {
		if ( is_string( $render_slug ) && 0 === strpos( $render_slug, 'disq_' ) ) {
			$this->enqueue_builder_5_styles();
		}

		return $output;
	}

	/**
	 * Whether this request will render a Squad module, as far as the head can tell.
	 *
	 * Reads the content that is already known when the head prints: the queried post,
	 * and the header, body and footer layouts the Theme Builder assigns to this request.
	 * It cannot see content rendered from somewhere else — a global layout, a popup,
	 * a widget — and does not need to: those modules still render through
	 * {@see \DiviSquad\Builder\Version5\Abstracts\Module::register_module()}, which
	 * fires `divi_squad_divi5_module_rendered`, and the stylesheet follows in the footer.
	 *
	 * The Visual Builder always gets it: there the page is drawn in the browser, and a
	 * module can be added to a page that has none yet.
	 *
	 * @since 5.1.1
	 *
	 * @return bool
	 */
	public function request_has_divi5_modules(): bool {
		$has_modules = function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled();

		if ( ! $has_modules ) {
			$posts = array();

			if ( is_singular() ) {
				$posts[] = get_queried_object();
			}

			if ( function_exists( 'et_theme_builder_get_template_layouts' ) ) {
				foreach ( (array) et_theme_builder_get_template_layouts() as $layout ) {
					// Divi keys each layout as `id` (int, 0 when unassigned) and `enabled` (bool).
					if ( is_array( $layout ) && true === ( $layout['enabled'] ?? false ) && is_numeric( $layout['id'] ?? null ) && (int) $layout['id'] > 0 ) {
						$posts[] = get_post( (int) $layout['id'] );
					}
				}
			}

			foreach ( $posts as $post ) {
				// A Divi 5 block — the prefix every Squad block is registered under, free
				// and premium alike — or a Divi 4 shortcode, which needs the same rules.
				// See self::enqueue_builder_5_styles_for_divi4_module().
				if ( $post instanceof WP_Post && ( false !== strpos( $post->post_content, '<!-- wp:squad-modules/' ) || false !== strpos( $post->post_content, '[disq_' ) ) ) {
					$has_modules = true;
					break;
				}
			}
		}

		/**
		 * Filters whether the module stylesheet loads in the head of this request.
		 *
		 * Return true to load it on every page, as it was before 5.1.1. Returning false
		 * does not stop a rendered module from loading it in the footer.
		 *
		 * @since 5.1.1
		 *
		 * @param bool $has_modules Whether a Squad module is expected on this request.
		 */
		return (bool) apply_filters( 'divi_squad_request_has_divi5_modules', $has_modules );
	}

	/**
	 * Register module assets
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	public function register( Assets_Manager $assets ): void {
		try {
			// Register all vendor scripts first.
			$this->register_magnific_popup( $assets );
			$this->register_vendor_scripts( $assets );
			$this->register_vendor_styles( $assets );

			// Register module scripts and styles.
			$this->register_module_scripts( $assets );
			$this->register_module_styles( $assets );

			/**
			 * Fires after module assets are registered
			 *
			 * @param Assets_Manager $assets Assets manager instance
			 */
			do_action( 'divi_squad_module_assets_registered', $assets );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to register module assets' );
		}
	}

	/**
	 * Enqueue frontend assets
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	public function enqueue( Assets_Manager $assets ): void {
		try {
			// Always enqueue common styles.
			$this->enqueue_common_styles( $assets );

			// Divi 5 module styles, in the head where a module is known to be coming.
			// They used to load on every page, and the stylesheet is 1.7 MB.
			if ( $this->request_has_divi5_modules() ) {
				$this->enqueue_builder_5_styles();
			}

			/**
			 * Fires after module assets are enqueued
			 *
			 * @param Assets_Manager $assets Assets manager instance
			 */
			do_action( 'divi_squad_module_assets_enqueued', $assets );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue module assets' );
		}
	}

	/**
	 * Enqueue builder assets
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	public function enqueue_builder( Assets_Manager $assets ): void {
		if ( ! DiviUtil::is_fb_enabled() ) {
			return;
		}

		try {
			// Enqueue form plugin styles.
			$this->enqueue_form_styles();

			// Enqueue module-specific styles.
			$assets->enqueue_script( 'magnific-popup' );
			$assets->enqueue_style( 'magnific-popup' );

			// Enqueue vendor scripts.
			$assets->enqueue_script( 'vendor-lottie' );
			$assets->enqueue_script( 'vendor-typed' );
			$assets->enqueue_script( 'vendor-light-gallery' );
			$assets->enqueue_script( 'vendor-images-loaded' );
			$assets->enqueue_script( 'vendor-scrolling-text' );

			// Enqueue vendor styles.
			$assets->enqueue_style( 'vendor-light-gallery' );

			/**
			 * Fires after builder assets are enqueued
			 *
			 * @param Assets_Manager $assets Assets manager instance
			 */
			do_action( 'divi_squad_builder_assets_enqueued', $assets );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue builder assets' );
		}
	}

	/**
	 * Register vendor scripts
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	private function register_vendor_scripts( Assets_Manager $assets ): void {
		$vendor_scripts = array(
			'lottie'         => array(
				'file' => 'lottie',
				'path' => 'vendor',
				'deps' => array( 'jquery' ),
			),
			'typed'          => array(
				'file' => 'typed.umd',
				'path' => 'vendor',
				'deps' => array( 'jquery' ),
			),
			'light-gallery'  => array(
				'file'     => 'lightgallery',
				'dev_file' => 'lightgallery.umd',
				'path'     => 'vendor',
				'deps'     => array( 'jquery' ),
			),
			'images-loaded'  => array(
				'file' => 'imagesloaded.pkgd',
				'path' => 'vendor',
				'deps' => array( 'jquery' ),
			),
			'scrolling-text' => array(
				'file' => 'jquery.marquee',
				'path' => 'vendor',
				'deps' => array( 'jquery' ),
			),
			'swiper'         => array(
				'file' => 'swiper-bundle',
				'path' => 'vendor',
				'deps' => array(),
			),
			'chartjs'        => array(
				'file' => 'chart.umd',
				'path' => 'vendor',
				'deps' => array(),
			),
		);

		/**
		 * Filter vendor script configurations
		 *
		 * @param array          $vendor_scripts Script configurations
		 * @param Assets_Manager $assets         Assets manager instance.
		 */
		$vendor_scripts = apply_filters( 'divi_squad_vendor_scripts', $vendor_scripts, $assets );

		foreach ( $vendor_scripts as $handle => $config ) {
			$assets->register_script( "vendor-$handle", $config );
		}
	}

	/**
	 * Register vendor styles
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	private function register_vendor_styles( Assets_Manager $assets ): void {
		$vendor_styles = array(
			'light-gallery' => array(
				'file' => 'lightgallery',
				'path' => 'vendor',
			),
			'swiper'        => array(
				'file' => 'swiper-bundle',
				'path' => 'vendor',
			),
		);

		/**
		 * Filter vendor style configurations
		 *
		 * @param array          $vendor_styles Style configurations
		 * @param Assets_Manager $assets        Assets manager instance.
		 */
		$vendor_styles = apply_filters( 'divi_squad_vendor_styles', $vendor_styles, $assets );

		foreach ( $vendor_styles as $handle => $config ) {
			if ( ! wp_style_is( "squad-vendor-$handle", 'registered' ) ) {
				$assets->register_style( "vendor-$handle", $config );
			}
		}
	}

	/**
	 * Register Magnific Popup
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	private function register_magnific_popup( Assets_Manager $assets ): void {
		$storage_path = get_template_directory_uri();
		if ( defined( 'ET_BUILDER_PLUGIN_URI' ) && DiviUtil::is_divi_builder_plugin_active() ) {
			$storage_path = ET_BUILDER_PLUGIN_URI;
		}

		// Register magnific-popup script.
		if ( ! wp_script_is( 'magnific-popup', 'registered' ) ) {
			$assets->register_script(
				'magnific-popup',
				array(
					'file'     => 'includes/builder/feature/dynamic-assets/assets/js/magnific-popup',
					'path'     => $storage_path,
					'deps'     => array( 'jquery' ),
					'external' => true,
				)
			);
		}

		// Register magnific-popup style.
		if ( ! wp_style_is( 'magnific-popup', 'registered' ) ) {
			$assets->register_style(
				'magnific-popup',
				array(
					'file'     => 'includes/builder/feature/dynamic-assets/assets/css/magnific_popup',
					'path'     => $storage_path,
					'deps'     => array( 'dashicons' ),
					'external' => true,
				)
			);
		}
	}

	/**
	 * Register module-specific scripts
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	private function register_module_scripts( Assets_Manager $assets ): void {
		$configs = array(
			'divider'           => array(),
			'ba-image-slider'   => array(
				'deps' => array( 'squad-vendor-images-loaded' ),
			),
			'gallery'           => array(
				'deps' => array(),
			),
			'image-carousel'    => array(
				'path'       => 'divi-builder-5',
				'deps'       => array( 'squad-vendor-swiper', 'squad-vendor-light-gallery' ),
				'style_deps' => array( 'squad-vendor-swiper', 'squad-vendor-light-gallery' ),
			),
			'logo-carousel'     => array(
				'path'       => 'divi-builder-5',
				'deps'       => array( 'squad-vendor-swiper' ),
				'style_deps' => array( 'squad-vendor-swiper' ),
			),
			'scrolling-text'    => array(
				'deps' => array( 'squad-vendor-scrolling-text' ),
			),
			'lottie'            => array(
				'deps' => array( 'squad-vendor-lottie' ),
			),
			'icon-box'          => array(
				'deps' => array( 'squad-vendor-lottie' ),
			),
			'advanced-tabs'     => array(
				'deps' => array( 'jquery' ),
			),
			'typing-text'       => array(
				'deps' => array( 'squad-vendor-typed' ),
			),
			'video-popup'       => array(
				'deps' => array( 'magnific-popup' ),
			),
			'post-grid'         => array(
				'deps' => array( 'wp-api-fetch' ),
			),
			'post-carousel'     => array(
				'path'       => 'divi-builder-5',
				'deps'       => array( 'squad-vendor-swiper' ),
				'style_deps' => array( 'squad-vendor-swiper' ),
			),
			'skill-bar'         => array(
				'path' => 'divi-builder-5',
			),
			'social-share'      => array(
				'path' => 'divi-builder-5',
			),
			'table-of-contents' => array(
				'path' => 'divi-builder-5',
			),
			'number-counter'    => array(
				'path' => 'divi-builder-5',
			),
			'countdown-timer'   => array(
				'path' => 'divi-builder-5',
			),
			'charts'            => array(
				'path' => 'divi-builder-5',
				'deps' => array( 'squad-vendor-chartjs' ),
			),
			'reading-progress'  => array(
				'path' => 'divi-builder-5',
				'deps' => array(),
			),
			'timeline'          => array(
				'path' => 'divi-builder-5',
			),
			'step-flow'         => array(
				'path' => 'divi-builder-5',
			),
			'image-hotspots'    => array(
				'path' => 'divi-builder-5',
			),
			'chat-button'       => array(
				'path' => 'divi-builder-5',
			),
			'data-table'        => array(
				'path' => 'divi-builder-5',
			),
			'text-highlighter'  => array(
				'path' => 'divi-builder-5',
			),
			'animated-heading'  => array(
				'path' => 'divi-builder-5',
			),
			'image-reveal'      => array(
				'path' => 'divi-builder-5',
			),
			'image-accordion'   => array(
				'path' => 'divi-builder-5',
			),
			'advanced-video'    => array(
				'path' => 'divi-builder-5',
				'deps' => array( 'magnific-popup' ),
			),
		);

		/**
		 * Filter module configurations
		 *
		 * @param array          $configs Module configurations
		 * @param Assets_Manager $assets  Assets manager instance.
		 */
		$module_configs = apply_filters( 'divi_squad_module_assets_configs', $configs, $assets );

		foreach ( $module_configs as $module => $config ) {
			$script_config = array(
				'file' => "modules/$module-bundle",
				'path' => $config['path'] ?? 'divi-builder-4',
				// Merge the default jQuery dependency with any module-specific dependencies
				// (e.g. a vendor library such as squad-vendor-swiper).
				'deps' => array_values( array_unique( array_merge( array( 'jquery' ), (array) ( $config['deps'] ?? array() ) ) ) ),
			);

			/**
			 * Merge module-specific configurations with default configurations.
			 *
			 * `path` and `deps` are already resolved above, so they are removed from the
			 * module config before merging to avoid the default winning over the override.
			 *
			 * @var array{ file: string, path?: string, prod_file?: string, dev_file?: string, pattern?: string, ext?: string, deps?: array<string> } $script_config
			 */
			$config_for_merge = $config;
			unset( $config_for_merge['path'], $config_for_merge['deps'] );
			$script_config = wp_parse_args( $script_config, $config_for_merge );

			$assets->register_script( "module-$module", $script_config );

			// Register corresponding style if exists.
			$style_deps = $config['style_deps'] ?? array();

			// Remove dependencies that are not needed for styles.
			unset( $config['deps'], $config['style_deps'] );

			$style_config = array(
				'file' => "modules/$module",
				'path' => 'divi-builder-4',
				'deps' => $style_deps,
				'ext'  => 'css',
			);

			/**
			 * Merge module-specific configurations with default configurations
			 *
			 * @var array{ file: string, path?: string, prod_file?: string, dev_file?: string, pattern?: string, ext?: string, deps?: array<string> } $style_config
			 */
			$style_config = wp_parse_args( $style_config, $config );

			if ( $assets->is_asset_path_exist( $style_config ) ) {
				$assets->register_style( "module-$module", $style_config );
			}
		}
	}

	/**
	 * Register module-specific styles
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	public function register_module_styles( Assets_Manager $assets ): void {
		// Register module-specific styles.
	}

	/**
	 * Enqueue form styles
	 */
	private function enqueue_form_styles(): void {
		$this->enqueue_cf7_styles();
		$this->enqueue_wpforms_styles();
		$this->enqueue_gravity_styles();
		$this->register_ninja_styles();
		$this->register_fluent_styles();
		$this->register_forminator_styles();
		$this->register_formidable_styles();
		$this->register_sureforms_styles();
		$this->register_everest_forms_styles();
		$this->register_happyforms_styles();
		$this->register_weforms_styles();
		$this->register_ws_form_styles();
	}

	// Form plugin style registration methods.

	/**
	 * Register Contact Form 7 styles
	 */
	private function enqueue_cf7_styles(): void {
		if ( ! class_exists( 'WPCF7' ) ) {
			return;
		}

		wp_enqueue_style( 'contact-form-7' );
	}

	/**
	 * Register WPForms styles
	 */
	private function enqueue_wpforms_styles(): void {
		if ( ! function_exists( 'wpforms' ) ) {
			return;
		}

		try {
			$min         = \wpforms_get_min_suffix();
			$wp_forms_re = \wpforms_get_render_engine();
			$disable_css = absint( \wpforms_setting( 'disable-css', '1' ) );
			$style_name  = 1 === $disable_css ? 'full' : 'base';

			if ( ! defined( 'WPFORMS_PLUGIN_URL' ) || ! defined( 'WPFORMS_VERSION' ) ) {
				return;
			}

			$style_handle = "wpforms-$wp_forms_re-$style_name";
			if ( ! wp_style_is( $style_handle, 'registered' ) ) {
				$style_path = \WPFORMS_PLUGIN_URL . "assets/css/frontend/$wp_forms_re/wpforms-$style_name$min.css";

				wp_register_style( $style_handle, $style_path, array(), \WPFORMS_VERSION );
			}

			wp_enqueue_style( $style_handle );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue WPForms styles' );
		}
	}

	/**
	 * Register Gravity Forms styles
	 */
	private function enqueue_gravity_styles(): void {
		if ( ! function_exists( 'gravity_form' ) ) {
			return;
		}

		try {
			$base_url = \GFCommon::get_base_url();
			$version  = \GFForms::$version;
			$dev_mode = defined( 'GF_SCRIPT_DEBUG' ) && \GF_SCRIPT_DEBUG;
			$min      = $dev_mode ? '' : '.min';

			$this->register_and_enqueue_gf_legacy_styles( $base_url, $version, $min );
			$this->register_and_enqueue_gf_modern_styles( $base_url, $version, $min );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Gravity Forms styles' );
		}
	}

	/**
	 * Register and enqueue legacy Gravity Forms styles.
	 *
	 * @since 3.0.0
	 *
	 * @param string $base_url Base URL for Gravity Forms.
	 * @param string $version  Gravity Forms version.
	 * @param string $min      Minification suffix.
	 */
	protected function register_and_enqueue_gf_legacy_styles( string $base_url, string $version, string $min ): void {
		$styles = array(
			'gform_theme_components' => "assets/css/dist/theme-components$min.css",
			'gform_theme_ie11'       => "assets/css/dist/theme-ie11$min.css",
			'gform_basic'            => "assets/css/dist/basic$min.css",
			'gform_theme'            => "assets/css/dist/theme$min.css",
		);

		foreach ( $styles as $handle => $path ) {
			if ( ! wp_style_is( $handle, 'registered' ) ) {
				wp_register_style( $handle, "$base_url/$path", array(), $version );
			}
		}

		wp_enqueue_style( 'gform_basic' );
		wp_enqueue_style( 'gform_theme' );
	}

	/**
	 * Register and enqueue modern Gravity Forms styles.
	 *
	 * @since 3.0.0
	 *
	 * @param string $base_url Base URL for Gravity Forms.
	 * @param string $version  Gravity Forms version.
	 * @param string $min      Minification suffix.
	 */
	protected function register_and_enqueue_gf_modern_styles( string $base_url, string $version, string $min ): void {
		$styles = array(
			'gravity_forms_theme_reset'      => "assets/css/dist/gravity-forms-theme-reset$min.css",
			'gravity_forms_theme_foundation' => "assets/css/dist/gravity-forms-theme-foundation$min.css",
			'gravity_forms_theme_framework'  => "assets/css/dist/gravity-forms-theme-framework$min.css",
			'gravity_forms_orbital_theme'    => "assets/css/dist/gravity-forms-orbital-theme$min.css",
		);

		foreach ( $styles as $handle => $path ) {
			if ( ! wp_style_is( $handle, 'registered' ) ) {
				wp_register_style( $handle, "$base_url/$path", array(), $version );
			}
		}

		wp_enqueue_style( 'gravity_forms_theme_reset' );
		wp_enqueue_style( 'gravity_forms_theme_foundation' );
		wp_enqueue_style( 'gravity_forms_theme_framework' );
		wp_enqueue_style( 'gravity_forms_orbital_theme' );
	}

	/**
	 * Register Ninja Forms styles
	 */
	private function register_ninja_styles(): void {
		if ( ! function_exists( 'Ninja_Forms' ) ) {
			return;
		}

		try {
			$ver     = \Ninja_Forms::VERSION;
			$css_dir = \Ninja_Forms::$url . 'assets/css/';

			$style = $this->get_ninja_setting( 'opinionated_styles' );
			switch ( $style ) {
				case 'light':
				case 'dark':
					wp_enqueue_style( 'nf-display', "{$css_dir}display-opinions-$style.css", array( 'dashicons' ), $ver );
					wp_enqueue_style( 'nf-font-awesome', "{$css_dir}font-awesome.min.css", array(), $ver );
					break;
				default:
					wp_enqueue_style( 'nf-display', "{$css_dir}display-structure.css", array( 'dashicons' ), $ver );
			}

			wp_enqueue_style( 'jBox', "{$css_dir}jBox.css", array(), $ver );
			wp_enqueue_style( 'rating', "{$css_dir}rating.css", array(), $ver );
			wp_enqueue_style( 'nf-flatpickr', "{$css_dir}flatpickr.css", array(), $ver );

			wp_enqueue_media();
			wp_enqueue_style( 'summernote', "{$css_dir}summernote.css", array(), $ver );
			wp_enqueue_style( 'codemirror', "{$css_dir}codemirror.css", array(), $ver );
			wp_enqueue_style( 'codemirror-monokai', "{$css_dir}monokai-theme.css", array(), $ver );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Ninja Forms styles' );
		}
	}

	/**
	 * Read a Ninja Forms global setting as a string.
	 *
	 * Ninja_Forms::get_setting() returns the stored setting value (for example the
	 * 'opinionated_styles' value such as 'light', 'dark' or 'structure'), even though
	 * the bundled stubs type it as a boolean. This wrapper normalizes the value to a
	 * string so callers can compare it against the real string options.
	 *
	 * @param string $key Setting key.
	 *
	 * @return string The setting value as a string.
	 */
	private function get_ninja_setting( string $key ): string {
		return (string) \Ninja_Forms()->get_setting( $key );
	}

	/**
	 * Register Fluent Forms styles
	 */
	private function register_fluent_styles(): void {
		if ( ! function_exists( 'wpFluentForm' ) ) {
			return;
		}

		try {
			$rtl_suffix          = is_rtl() ? '-rtl' : '';
			$fluent_form_css     = \fluentFormMix( "css/fluent-forms-public$rtl_suffix.css" );
			$fluent_form_def_css = \fluentFormMix( "css/fluentform-public-default$rtl_suffix.css" );

			wp_enqueue_style( 'fluent-form-styles', $fluent_form_css, array(), \FLUENTFORM_VERSION );
			wp_enqueue_style( 'fluentform-public-default', $fluent_form_def_css, array(), \FLUENTFORM_VERSION );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Fluent Forms styles' );
		}
	}

	/**
	 * Register Forminator styles
	 */
	private function register_forminator_styles(): void {
		if ( ! class_exists( \Forminator_API::class ) ) {
			return;
		}

		try {
			// Get the Forminator asset URL.
			$asset_url = \forminator_plugin_url() . 'assets/forminator-ui/css/';

			// Enqueue Forminator styles.
			\Forminator_Assets_Enqueue::fui_enqueue_style( 'forminator-ui-icons', $asset_url . 'forminator-icons.min.css' );
			\Forminator_Assets_Enqueue::fui_enqueue_style( 'forminator-ui-utilities', $asset_url . 'src/forminator-utilities.min.css' );
			\Forminator_Assets_Enqueue::fui_enqueue_style( 'forminator-ui-grid-open', $asset_url . 'src/grid/forminator-grid.open.min.css' );
			\Forminator_Assets_Enqueue::fui_enqueue_style( 'forminator-ui-grid-enclosed', $asset_url . 'src/grid/forminator-grid.enclosed.min.css' );
			\Forminator_Assets_Enqueue::fui_enqueue_style( 'forminator-ui-basic', $asset_url . 'forminator-base.min.css' );
			\Forminator_Assets_Enqueue::fui_enqueue_style( 'forminator-ui', $asset_url . 'src/forminator-ui.min.css' );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Forminator styles' );
		}
	}

	/**
	 * Register Formidable Forms styles.
	 *
	 * @since 3.4.0
	 *
	 * @return void
	 */
	private function register_formidable_styles(): void {
		if ( ! class_exists( 'FrmForm' ) ) {
			return;
		}

		try {
			// Formidable registers its public stylesheet under the `formidable` handle.
			if ( wp_style_is( 'formidable', 'registered' ) ) {
				wp_enqueue_style( 'formidable' );
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Formidable Forms styles' );
		}
	}

	/**
	 * Register SureForms styles.
	 *
	 * @since 3.4.0
	 *
	 * @return void
	 */
	private function register_sureforms_styles(): void {
		if ( ! defined( 'SRFM_VER' ) ) {
			return;
		}

		try {
			foreach ( array( 'srfm-form', 'srfm-common', 'srfm-frontend' ) as $handle ) {
				if ( wp_style_is( $handle, 'registered' ) ) {
					wp_enqueue_style( $handle );
				}
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue SureForms styles' );
		}
	}

	/**
	 * Register Everest Forms styles.
	 *
	 * Everest Forms registers a single frontend stylesheet, `everest-forms-general`
	 * (`includes/class-evf-frontend-scripts.php`), and enqueues it only when it detects a
	 * form on the page. A form embedded through this module is rendered too late for that
	 * detection, which is the same reason every other styler here re-enqueues its plugin's
	 * own stylesheet.
	 *
	 * The per-form `evf-frontend-default-css` sheet is deliberately not touched: Everest
	 * Forms enqueues it from the shortcode itself when the form opts into its theme style,
	 * so it is already handled by the time the form renders.
	 *
	 * @since 5.0.0
	 *
	 * @return void
	 */
	private function register_everest_forms_styles(): void {
		if ( ! defined( 'EVF_VERSION' ) ) {
			return;
		}

		try {
			foreach ( array( 'everest-forms-general' ) as $handle ) {
				if ( wp_style_is( $handle, 'registered' ) ) {
					wp_enqueue_style( $handle );
				}
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Everest Forms styles' );
		}
	}

	/**
	 * Register Happyforms styles.
	 *
	 * Happyforms splits its frontend CSS in two — `happyforms-color` and `happyforms-layout`,
	 * registered by `HappyForms_Form_Assets::print_frontend_styles()` — and only when style
	 * concatenation is off. With it on (the default) the plugin prints a plain `<link>` during
	 * render instead, with no handle to enqueue and nothing to miss.
	 *
	 * So both handles are enqueued when they exist, and the concatenated path is left alone.
	 * `happyforms-frontend` is deliberately not here: despite the name it is a *script*
	 * handle, not a stylesheet.
	 *
	 * @since 5.0.0
	 *
	 * @return void
	 */
	private function register_happyforms_styles(): void {
		if ( ! defined( 'HAPPYFORMS_VERSION' ) ) {
			return;
		}

		try {
			foreach ( array( 'happyforms-color', 'happyforms-layout' ) as $handle ) {
				if ( wp_style_is( $handle, 'registered' ) ) {
					wp_enqueue_style( $handle );
				}
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue Happyforms styles' );
		}
	}

	/**
	 * Register weForms styles.
	 *
	 * Frontend assets are enqueued by weForms from the shortcode itself
	 * (`WeForms_Frontend_Form::render_shortcode()` calls `register_frontend()` then
	 * `enqueue_frontend()`), which is late enough to be missed for a form embedded through
	 * this module — the same reason every other styler here re-enqueues its plugin's own
	 * stylesheet.
	 *
	 * The stylesheet is registered as `weforms-css`
	 * (`WeForms_Scripts_Styles::get_frontend_styles()`), pointing at WP User Frontend's
	 * `frontend-forms.css` — weForms is built on WPUF and ships its stylesheet under its own
	 * handle. The vendor sheets it registers beside it (sweetalert2, jQuery UI) are left
	 * alone: neither styles the form.
	 *
	 * @since 5.0.0
	 *
	 * @return void
	 */
	private function register_weforms_styles(): void {
		if ( ! defined( 'WEFORMS_VERSION' ) ) {
			return;
		}

		try {
			foreach ( array( 'weforms-css' ) as $handle ) {
				if ( wp_style_is( $handle, 'registered' ) ) {
					wp_enqueue_style( $handle );
				}
			}
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue weForms styles' );
		}
	}

	/**
	 * Enqueue WS Form's own frontend styles.
	 *
	 * WS Form is asked rather than guessed at. Unlike every sibling here it does not register a
	 * stable handle to re-enqueue: it enqueues directly, and the handles it uses
	 * (`ws-form-layout`, `ws-form-skin`) point at per-form CSS generated from the site's style
	 * settings — either compiled into the uploads directory or served from a REST route. Naming
	 * them here would break the first time a site switched between those two modes.
	 *
	 * `wsf_enqueue_visual_builder` is WS Form's own sanctioned entry point for exactly this; its
	 * Divi, Elementor and Breakdance integrations use it. It also turns on the full style set
	 * rather than the pruned subset a single form would normally load, which matters for a
	 * styler: the pruned build contains only what the embedded form happens to use, and the
	 * design groups have to hold for any form.
	 *
	 * @since 5.0.1
	 *
	 * @return void
	 */
	private function register_ws_form_styles(): void {
		if ( ! defined( 'WS_FORM_VERSION' ) ) {
			return;
		}

		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WS Form's own hook, fired not defined; prefixing it would call nothing.
			do_action( 'wsf_enqueue_visual_builder' );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue WS Form styles' );
		}
	}

	/**
	 * Enqueue common styles
	 *
	 * @param Assets_Manager $assets Assets manager instance.
	 */
	private function enqueue_common_styles( Assets_Manager $assets ): void {
		// $assets->enqueue_style( 'handle' );.
	}
}
