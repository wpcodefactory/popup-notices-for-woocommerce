<?php
/**
 * Pop-up Notices for WooCommerce (TTT) - Core Class
 *
 * @version 2.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

namespace WPFactory\PNWC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'WPFactory\PNWC\Core' ) ) {

	class Core {

		public $plugin_info = array();
		public $modal;

		/**
		 * $free_version_file_system_path.
		 *
		 * @since 1.4.7
		 */
		protected $free_version_file_system_path;

		/**
		 * Call this method to get singleton
		 * @return Core
		 */
		public static function instance() {
			static $instance = false;
			if ( $instance === false ) {
				$instance = new static();
			}

			return $instance;
		}

		/**
		 * Setups plugin.
		 *
		 * @version 1.0.0
		 * @since 1.0.0
		 *
		 * @param $args
		 */
		public function setup( $args ) {
			$args = wp_parse_args( $args, array(
				'path' => '' // __FILE__
			) );

			$this->plugin_info = $args;
		}

		/**
		 * Gets plugin url.
		 *
		 * @version 1.0.0
		 * @since 1.0.0
		 *
		 * @return string
		 */
		public function get_plugin_url() {
			$path = $this->plugin_info['path'];

			return plugin_dir_url( $path );
		}

		/**
		 * Gets plugins dir.
		 *
		 * @version 1.0.0
		 * @since 1.0.0
		 *
		 * @return string
		 */
		public function get_plugin_dir() {
			$path = $this->plugin_info['path'];
			return untrailingslashit( plugin_dir_path( $path ) ) . DIRECTORY_SEPARATOR;;
		}

		/**
		 * Initializes.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @return Core
		 */
		public function init() {

			//Localization.
		    $this->handle_localization();

			// Move WC Settings tab to WPFactory menu.
			add_action( 'init', array( $this, 'move_wc_settings_tab_to_wpfactory_menu' ) );

			// Adds compatibility with HPOS and with the Cart and Checkout blocks.
			add_action( 'before_woocommerce_init', function () {
				$this->declare_compatibility_with_hpos( $this->plugin_info['path'] );
				if ( ! empty( $this->get_free_version_filesystem_path() ) ) {
					$this->declare_compatibility_with_hpos( $this->get_free_version_filesystem_path() );
				}
			} );

			$install = new Install();
			$install->init();

			$this->set_admin();

			// Which options are locked in the free version. Also needed on the settings page while the popups are switched off.
			add_filter( 'ttt_pnwc_license_data', array( $this, 'setup_license_data' ), 10, 2 );

			if ( 'yes' === get_option( 'ttt_pnwc_opt_enable', 'yes' ) ) {
				add_action( 'wp_enqueue_scripts', array( $this, 'add_scripts' ) );

				// Modal
				$modal = new Modal();
				$modal->init();
				$this->modal = $modal;

				add_filter( 'ttt_pnwc_localize_script', array( $this, 'localize_js_options' ) );

				// Hide WooCommerce Notices
				add_action( 'wp_enqueue_scripts', array( $this, 'hide_woocommerce_notices' ) );
				add_action( 'wp_head', array( $this, 'print_hiding_script' ), 1 );
			}
		}

		/**
		 * move_wc_settings_tab_to_wpfactory_submenu.
		 *
		 * @version 1.5.3
		 * @since   1.5.3
		 *
		 * @return void
		 */
		function move_wc_settings_tab_to_wpfactory_menu() {
			if ( ! is_admin() ) {
				return;
			}
			//require_once plugin_dir_path( $this->get_free_version_filesystem_path() ) . 'vendor/autoload.php';
			$wpf_admin_menu = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();
			$wpf_admin_menu->move_wc_settings_tab_to_wpfactory_menu( array(
				'wc_settings_tab_id' => 'ttt-pnwc',
				'menu_title'         => __( 'Popups', 'popup-notices-for-woocommerce' ),
				'page_title'         => __( 'Popups for WooCommerce: Add to Cart, Checkout & More', 'popup-notices-for-woocommerce' ),
				'plugin_icon' => array(
					'get_url_method'    => 'wporg_plugins_api',
					'wporg_plugin_slug' => 'popup-notices-for-woocommerce',
					'style'             => 'margin-left:-4px',
				)
			) );
		}

		/**
		 * Declare compatibility with custom order tables and with the Cart and Checkout blocks.
		 *
		 * @version 2.0.0
		 * @since   1.4.7
		 *
		 * @param $filesystem_path
		 *
		 * @return void
		 * @link    https://github.com/woocommerce/woocommerce/wiki/High-Performance-Order-Storage-Upgrade-Recipe-Book#declaring-extension-incompatibility
		 *
		 */
		function declare_compatibility_with_hpos( $filesystem_path ) {
			if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $filesystem_path, true );
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $filesystem_path, true );
			}
		}

		/**
		 * get_free_version_filesystem_path.
		 *
		 * @version 3.0.3
		 * @since   3.0.3
		 *
		 * @return mixed
		 */
		public function get_free_version_filesystem_path() {
			return $this->free_version_file_system_path;
		}

		/**
		 * set_free_version_filesystem_path.
		 *
		 * @version 3.0.3
		 * @since   3.0.3
		 *
		 * @param   mixed  $free_version_file_system_path
		 */
		public function set_free_version_filesystem_path( $free_version_file_system_path ) {
			$this->free_version_file_system_path = $free_version_file_system_path;
		}

		/**
		 * Selector of the notices that Cart, Checkout and other blocks show.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   string  $type  error, success or info.
		 *
		 * @return string
		 */
		function get_block_notice_selector( $type ) {
			if ( 'yes' !== get_option( 'ttt_pnwc_opt_block_notices', 'yes' ) ) {
				return '';
			}
			// Messages that are a fixed part of the Checkout block, like "no payment methods", are not notices.
			$banner = '.wc-block-components-notice-banner%s:not([class*="wc-block-checkout__"])';
			$css    = array(
				'error'   => sprintf( $banner, '.is-error' ),
				'success' => sprintf( $banner, '.is-success' ),
				'info'    => sprintf( $banner, '.is-info' ) . ', ' . sprintf( $banner, '.is-warning' ),
			);
			return $css[ $type ];
		}

		/**
		 * Selectors of notices of other plugins and themes, as set by the merchant.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   string  $type  error, success or info.
		 *
		 * @return string
		 */
		function get_extra_notice_selector( $type ) {
			$selector = str_replace( array( '{', '}', '<', ';' ), '', (string) get_option( 'ttt_pnwc_opt_selectors_' . $type, '' ) );
			return trim( $selector, " \t\n\r\0\x0B," );
		}

		/**
		 * get_hidden_notices_selector.
		 *
		 * @version 2.0.0
		 * @since   1.3.7
		 */
		function get_hidden_notices_selector() {
			$types     = array(
				'error'   => array( '.woocommerce-error', 'error_wrapper' ),
				'success' => array( '.woocommerce-message', 'success' ),
				'info'    => array( '.woocommerce-info', 'info' ),
			);
			$selectors = array();
			foreach ( $types as $type => $classic ) {
				if ( 'yes' !== get_option( 'ttt_pnwc_opt_hide_' . $type . '_enable', 'no' ) ) {
					continue;
				}
				$selectors[] = apply_filters( 'ttt_pnwc_notice_selector', $classic[0], $classic[1] );
				$selectors[] = $this->get_block_notice_selector( $type );
				$selectors[] = $this->get_extra_notice_selector( $type );
			}
			return implode( ', ', array_filter( $selectors ) );
		}

		/**
		 * Hides default WooCommerce Notices.
		 *
		 * Only once the script in the head is running, and never a notice that did not get a popup.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function hide_woocommerce_notices() {
			$notices_selector = $this->get_hidden_notices_selector();
			if ( ! empty( $notices_selector ) ) {
				$style = 'html.ttt-pnwc-js :is(' . $notices_selector . '):not(.ttt-pnwc-keep){display:none !important}';
				wp_add_inline_style( 'ttt-pnwc', $style );
			}
		}

		/**
		 * Switches on the hiding of notices, and off again if the popup script does not start.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function print_hiding_script() {
			if ( '' === $this->get_hidden_notices_selector() || ! Restrictive_Loading::is_allowed_to_load() ) {
				return;
			}
			wp_print_inline_script_tag(
				'(function(w,d,a,r){' .
					'if(a.length&&a.indexOf(new RegExp(r,"i").test(navigator.userAgent)?"mobile":"desktop")<0){return;}' .
					'd.classList.add("ttt-pnwc-js");' .
					'w.addEventListener("load",function(){setTimeout(function(){if(!w.ttt_pnwc_ready){d.classList.remove("ttt-pnwc-js");}},3000);});' .
				'})(window,document.documentElement,' . wp_json_encode( $this->get_allowed_device_types() ) . ',' . wp_json_encode( self::MOBILE_REGEX ) . ');',
				array( 'id' => 'ttt-pnwc-hiding' )
			);
		}

		/**
		 * Phones, as told by their browser. The check runs in the browser, so it also works with a page cache.
		 *
		 * @since 2.0.0
		 */
		const MOBILE_REGEX = 'android.+mobile|iphone|ipod|blackberry|bb\d+.+mobile|iemobile|windows phone|windows ce|opera m(ob|in)i|mobile.+firefox|webos|palm|symbian|kindle|fennec|maemo|silk.+mobile';

		/**
		 * get_allowed_device_types.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return array Empty for all devices.
		 */
		function get_allowed_device_types() {
			return array_values( array_intersect( (array) get_option( 'ttt_pnwc_opt_allowed_device_types', array() ), array( 'mobile', 'desktop' ) ) );
		}

		/**
		 * How each notice type is shown: "popup" or "corner".
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return array
		 */
		function get_display_types() {
			$result = array();
			foreach ( array( 'error', 'success', 'info' ) as $type ) {
				$display         = apply_filters( 'ttt_pnwc_display_type', get_option( 'ttt_pnwc_opt_display', 'popup' ), $type );
				$result[ $type ] = 'corner' === $display ? 'corner' : 'popup';
			}
			return $result;
		}

		/**
		 * setup license data.
		 *
		 * @version 1.5.5
		 * @since   1.0.0
		 *
		 * @param $value
		 * @param string $data_type
		 *
		 * @return bool|string
		 */
		public function setup_license_data( $value, $data_type = 'is_free' ) {
			switch ( $data_type ) {
				case 'disabled_attribute':
					$value = 'disabled';
					//$value = array( 'disabled' => 'disabled' );
				break;
				case 'readonly_attribute':
					$value = 'readonly';
					//$value = array( 'disabled' => 'disabled' );
				break;
				case 'multiline_info':
					$value = '<span class="ttt-wpan-premium">' . sprintf(
						/* translators: %s: link to the premium version page. */
						__( "The <a target='_blank' href='%s'>Premium</a> version will unlock a textarea field adding possibility for multiple values", 'popup-notices-for-woocommerce' ),
						'https://wpfactory.com/item/popup-notices-for-woocommerce/'
					) . '</span>';
					//$value = 'readonly';
					//$value = array( 'disabled' => 'disabled' );
				break;
				case 'premium_info':
					$value = '<span class="ttt-wpan-premium pnwc-inline-message" style="margin-top:3px;"><i style="margin-right:2px" class="pnwc-icon dashicons-before dashicons-awards"></i>' . sprintf(
						/* translators: %s: link to the premium version page. */
						__( 'Disabled options can be unlocked using the <a href="%s" target="_blank">Pro version</a>', 'popup-notices-for-woocommerce' ),
						'https://wpfactory.com/item/popup-notices-for-woocommerce/'
					) . '</span>';
				break;
				/*case 'customizer_popup_panel_url':
					$query['autofocus[panel]'] = 'ttt_pnwc';
					$panel_link = add_query_arg( $query, admin_url( 'customize.php' ) );
					//$value = admin_url( 'customize.php' );
					$value = $panel_link;
				break;*/
				default:
					$value = true;
				break;
			}

			return $value;
		}

		/**
		 * Sets admin.
		 *
		 * @version 1.0.1
		 * @since 1.0.1
		 */
		private function set_admin() {
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'create_admin_settings' ), 15 );

			// Add settings link on plugins page
			$path = $this->plugin_info['path'];
			add_filter( 'plugin_action_links_' . plugin_basename( $path ), array( $this, 'add_action_links' ) );
		}

		/**
		 * Adds action links.
		 *
		 * @version 1.5.4
		 * @since 1.0.1
		 *
		 * @param $links
		 *
		 * @return array
		 */
		public function add_action_links( $links ) {
			$mylinks = array(
				'<a href="' . admin_url( 'admin.php?page=wc-settings&tab=ttt-pnwc' ) . '">' . esc_html__( 'Settings', 'popup-notices-for-woocommerce' ) . '</a>',
			);

			//if ( true === apply_filters( 'ttt_pnwc_license_data', true, 'is_free') ) {
			$mylinks[] = '<a href="https://wpfactory.com/item/popup-notices-for-woocommerce/">' . __( 'Unlock All', 'popup-notices-for-woocommerce' ) . '</a>';

			//}

			return array_merge( $mylinks, $links );
		}

		/**
		 * Adds scripts.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function add_scripts() {
			if ( ! Restrictive_Loading::is_allowed_to_load() ) {
				return;
			}
			$plugin     = \WPFactory\PNWC\Core::instance();
			$suffix     = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
			$plugin_dir = $plugin->get_plugin_dir();
			$plugin_url = $plugin->get_plugin_url();

			// Main css file
			$css_file = 'pnwc-frontend' . $suffix . '.css';
			$css_ver  = gmdate( "ymd-Gis", filemtime( $plugin_dir . 'assets/css/' . $css_file ) );
			wp_register_style( 'ttt-pnwc', $plugin_url . 'assets/css/' . $css_file, array(), $css_ver );
			wp_enqueue_style( 'ttt-pnwc' );

			// Font Awesome.
			$font_awesome_opt = get_option( 'ttt_pnwc_opt_fa', Install::get_default( 'ttt_pnwc_opt_fa' ) );
			if ( filter_var( $font_awesome_opt, FILTER_VALIDATE_BOOLEAN ) !== false ) {
				wp_register_style( 'ttt-pnwc-font-awesome', $this->get_font_awesome_css_url(), array(), $css_ver );
				wp_enqueue_style( 'ttt-pnwc-font-awesome' );
			}

			// Main js file
			$js_file = 'pnwc-frontend' . $suffix . '.js';
			$js_ver  = gmdate( "ymd-Gis", filemtime( $plugin_dir . 'assets/js/' . $js_file ) );
			wp_register_script( 'ttt-pnwc', $plugin_url . 'assets/js/' . $js_file, array(
				'jquery',
				'ttt_pnwc_micromodal'
			), $js_ver, true );
			wp_enqueue_script( 'ttt-pnwc' );
			wp_add_inline_script( 'ttt-pnwc', 'const ttt_pnwc_info = ' . wp_json_encode( apply_filters( 'ttt_pnwc_localize_script', array(
					'themeURI'           => get_theme_file_uri(),
					'pluginURL'          => untrailingslashit( plugin_dir_url( $this->plugin_info['path'] ) ),
					'icon_default_class' => 'default-icon',
					'error_icon_class'   => '',
					'info_icon_class'    => '',
					'success_icon_class' => '',
					'click_inside_close' => get_option( 'ttt_pnwc_opt_click_inside_close', 'no' ),
					'modulesRequired'    => apply_filters( 'ttt_pnwc_frontend_js_modules_required', array() )
				) ), JSON_HEX_TAG ), 'before'
			);
		}

		/**
		 * get_font_awesome_css_url.
		 *
		 * Font Awesome 6.4.2 comes with the plugin. Nothing is loaded from other servers.
		 *
		 * @version 2.0.0
		 * @since   1.5.5
		 *
		 * @return string
		 */
		public function get_font_awesome_css_url() {
			return $this->get_plugin_url() . 'assets/vendor/fontawesome/css/all.min.css';
		}

		/**
		 * Handle Localization.
		 *
		 * @version 1.5.5
		 * @since   1.0.4
		 */
		public function handle_localization() {
			$domain = 'popup-notices-for-woocommerce';
			$locale = apply_filters( 'plugin_locale', get_locale(), $domain ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WP core filter.
			$loaded = load_textdomain( $domain, trailingslashit( WP_LANG_DIR ) . 'plugins' . '/' . $domain . '/' . $domain . '-' . $locale . '.mo' );
			if ( ! $loaded ) {
				$loaded = load_textdomain( $domain, plugin_dir_path( $this->plugin_info['path'] ) . 'src/languages/' . $domain . '-' . $locale . '.mo' );
			}
			return $loaded;
		}

		/**
		 * Passes admin settings to JS.
		 *
		 * @version 2.0.0
		 * @since   1.0.2
		 *
		 * @param $data
		 *
		 * @return mixed
		 */
		public function localize_js_options( $data ) {
			if ( ! Restrictive_Loading::is_allowed_to_load() ) {
				return;
			}

		    // Notice Types
			$data['types'] = array(
				'error'   => get_option( 'ttt_pnwc_opt_type_error_enable', 'yes' ),
				'info'    => get_option( 'ttt_pnwc_opt_type_info_enable', Install::get_default( 'ttt_pnwc_opt_type_info_enable' ) ),
				'success' => get_option( 'ttt_pnwc_opt_type_success_enable', 'yes' ),
			);

			// Ajax opt
			$data['ajax_opt'] = get_option( 'ttt_pnwc_opt_ajax', 'yes' );

			// Ignored Messages
			$ignored_messages_field               = html_entity_decode( get_option( 'ttt_pnwc_opt_ignore_msg_field', '<p></p>' ) );
			$data['ignored_msg']['field']         = ! empty( $ignored_messages_field ) ? explode( "\n", str_replace( "\r", "", $ignored_messages_field ) ) : '';
			$data['ignored_msg']['search_method'] = get_option( 'ttt_pnwc_opt_ignore_search_method', Install::get_default( 'ttt_pnwc_opt_ignore_search_method' ) );
			$data['ignored_msg']['regex_flags']   = get_option( 'ttt_pnwc_opt_ignore_msg_regex_f', 'i' );

			// Notices of blocks and of other plugins
			$data['selectors'] = array();
			foreach ( array( 'error', 'success', 'info' ) as $type ) {
				$data['selectors'][ $type ] = array(
					'block' => $this->get_block_notice_selector( $type ),
					'extra' => $this->get_extra_notice_selector( $type ),
				);
			}
			$data['hidden_selector'] = $this->get_hidden_notices_selector();

			// Devices
			$data['devices']       = $this->get_allowed_device_types();
			$data['mobile_regex']  = self::MOBILE_REGEX;

			// Popup or corner message
			$data['display'] = $this->get_display_types();
			$data['corner']  = array(
				'position' => sanitize_html_class( get_option( 'ttt_pnwc_opt_corner_position', 'bottom-right' ) ),
				'time'     => max( 0, (float) get_option( 'ttt_pnwc_opt_corner_time', 6 ) ),
			);

			// Texts
			$data['texts'] = array(
				'close'          => __( 'Close', 'popup-notices-for-woocommerce' ),
				'messages'       => __( 'Shop messages', 'popup-notices-for-woocommerce' ),
				'sample_success' => __( 'This is a success message.', 'popup-notices-for-woocommerce' ),
				'sample_error'   => __( 'This is an error message.', 'popup-notices-for-woocommerce' ),
				'sample_info'    => __( 'This is an info message.', 'popup-notices-for-woocommerce' ),
				'sample_link'    => __( 'Messages can also have <a href="#">links</a>.', 'popup-notices-for-woocommerce' ),
			);

			return $data;
		}

		/**
		 * Creates admin settings.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 *
		 * @param $settings
		 *
		 * @return mixed
		 */
		public function create_admin_settings( $settings ) {
			if ( is_object( ( $settings ) ) ) {
				$obj        = $settings;
				$settings   = array();
				$settings[] = $obj;
			}
			$settings[] = new Admin_Settings();

			return $settings;
		}
	}
}