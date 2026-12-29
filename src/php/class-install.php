<?php
/**
 * Popups for WooCommerce - Install Class
 *
 * Tells new stores from stores that already used the plugin, so an update never changes how a running store works.
 *
 * @version 2.0.0
 * @since   2.0.0
 * @author  WPFactory
 */

namespace WPFactory\PNWC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'WPFactory\PNWC\Install' ) ) {

	class Install {

		/**
		 * Option with "new" or "existing".
		 *
		 * @since 2.0.0
		 */
		const OPTION = 'ttt_pnwc_store';

		/**
		 * init.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function init() {
			add_action( 'init', array( $this, 'mark_existing_store' ) );
		}

		/**
		 * The plugin was already active before this version, as the activation did not mark the store.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function mark_existing_store() {
			if ( false === get_option( self::OPTION ) ) {
				update_option( self::OPTION, 'existing' );
			}
		}

		/**
		 * Activation: a store without any saved option of the plugin is new.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public static function on_activation() {
			global $wpdb;
			if ( false !== get_option( self::OPTION ) ) {
				return;
			}
			$has_options = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 1", $wpdb->esc_like( 'ttt_pnwc_' ) . '%' )
			);
			update_option( self::OPTION, ( $has_options ? 'existing' : 'new' ) );
		}

		/**
		 * is_new_store.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return bool
		 */
		public static function is_new_store() {
			return 'new' === get_option( self::OPTION );
		}

		/**
		 * Default value of an option. New stores start with better values, other stores keep the ones they had.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   string  $option
		 *
		 * @return mixed
		 */
		public static function get_default( $option ) {
			$is_new   = self::is_new_store();
			$defaults = array(
				'ttt_pnwc_opt_type_info_enable'     => $is_new ? 'no' : 'yes', // "Have a coupon?" is an info notice on every checkout.
				'ttt_pnwc_opt_ignore_search_method' => $is_new ? 'partial_comparison' : 'full_comparison',
				'ttt_pnwc_opt_fa'                   => $is_new ? apply_filters( 'ttt_pnwc_font_awesome_default', 'no' ) : 'yes', // The free version has no icons that need it.
				'ttt_pnwc_opt_auto_close_types'     => $is_new ? array( 'success', 'info' ) : array(), // Errors must not go away by themselves.
			);
			return isset( $defaults[ $option ] ) ? $defaults[ $option ] : '';
		}
	}
}
