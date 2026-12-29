<?php
/**
 * Pop-up Notices for WooCommerce (TTT) - Modal
 *
 * @version 2.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

namespace WPFactory\PNWC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'WPFactory\PNWC\Modal' ) ) {

	class Modal {

		/**
		 * Initializes
		 *
		 * @version 1.5.6
		 * @since   1.0.0
		 */
		public function init() {
			add_action( 'wp_footer', array( $this, 'add_modal_html' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'add_modal_scripts' ) );
			add_filter( 'ttt_pnwc_modal_template', array( $this, 'handle_outside_click' ), 20 );
			//add_filter( 'ttt_pnwc_modal_template', array( $this, 'replace_template_variables' ) );
		}

		/**
		 * handle_outside_click.
		 *
		 * @version 1.2.7
		 * @since   1.2.7
		 *
		 * @param $template
		 *
		 * @return null|string|string[]
		 */
		function handle_outside_click( $template ) {
			if (
				'yes' === get_option( 'ttt_pnwc_opt_prevent_closing_if_clicking_out', 'no' )
				&& preg_match( '/\<div.+class\=\"ttt-pnwc-overlay\".+\>/', $template, $output_array )
			) {
				$template = preg_replace( '/(\<div.+class\=\"ttt-pnwc-overlay\")(.+)?(\sdata-micromodal-close)/', '$1$2', $template );
			}

			return $template;
		}

		/**
		 * Adds modal scripts
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function add_modal_scripts() {
			if ( ! Restrictive_Loading::is_allowed_to_load() ) {
				return;
			}
			// Micromodal comes with the plugin. Nothing is loaded from other servers.
			$plugin  = \WPFactory\PNWC\Core::instance();
			$suffix  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
			$js_file = 'assets/vendor/micromodal/micromodal' . $suffix . '.js';
			$js_ver  = gmdate( 'ymd-Gis', filemtime( $plugin->get_plugin_dir() . $js_file ) );

			wp_register_script( 'ttt_pnwc_micromodal', $plugin->get_plugin_url() . $js_file, array( 'jquery' ), $js_ver, true );
			wp_enqueue_script( 'ttt_pnwc_micromodal' );
		}

		/**
		 * Adds modal html
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function add_modal_html() {
			if ( ! Restrictive_Loading::is_allowed_to_load() ) {
				return;
			}
			$template_obj     = new Template();
			$default_template = $template_obj->get_default_template();
			$template         = apply_filters( 'ttt_pnwc_modal_template', $default_template );
			$template         = $template_obj->replace_template_variables( $template );
			$template         = $template_obj->add_accessible_name( $template );
			echo wp_kses( $template, wp_kses_allowed_html( 'post' ) );
		}
	}
}