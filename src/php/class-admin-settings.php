<?php
/**
 * Pop-up Notices for WooCommerce (TTT) - Admin Settings
 *
 * @version 2.0.0
 * @since   1.0.0
 * @author  WPFactory
 */

namespace WPFactory\PNWC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'WPFactory\PNWC\Admin_Settings' ) ) {

	class Admin_Settings extends \WC_Settings_Page {

		/**
		 * Settings cards that are not on the General tab.
		 *
		 * @since 2.0.0
		 */
		const TABS = array(
			'ttt_pnwc_opt_atc_popup'                => 'added_to_cart',
			'ttt_pnwc_opt_ajax_add_to_cart_notice'  => 'added_to_cart',
			'ttt_pnwc_opt_ignore_msg'               => 'messages',
			'ttt_pnwc_opt_style'                    => 'style',
			'ttt_pnwc_opt_audio'                    => 'style',
			'ttt_pnwc_opt_fa_opts'                  => 'style',
			'ttt_pnwc_opt_other_notices'            => 'compatibility',
			'ttt_pnwc_opt_restrictive_loading'      => 'advanced',
			'ttt_pnwc_opt_cookie'                   => 'advanced',
			'ttt_pnwc_opt_scroll'                   => 'advanced',
		);

		/**
		 * Setup settings class
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id    = 'ttt-pnwc';
			$this->label = __( 'Popups', 'popup-notices-for-woocommerce' );

			add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_settings_page' ), 20 );
			add_action( 'woocommerce_settings_' . $this->id, array( $this, 'output' ) );
			add_action( 'woocommerce_settings_save_' . $this->id, array( $this, 'save' ) );
			add_filter( 'ttt_pnwc_settings_general', array( $this, 'handle_admin_license_settings' ), PHP_INT_MAX );
			add_filter( 'ttt_pnwc_settings_compatibility', array( $this, 'handle_admin_license_settings' ), PHP_INT_MAX );
			add_filter( 'ttt_pnwc_settings_messages', array( $this, 'handle_admin_license_settings' ), PHP_INT_MAX );

			// Allow regex values using allow_raw_values
			add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize_raw_values' ), 10, 3 );

			// The bar at the top and the style
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_files' ) );
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );
		}

		/**
		 * Sanitizes raw values on 'allow_raw_values' fields with htmlentities()
		 *
		 * @version 1.2.5
		 * @since 1.1.2
		 *
		 * @param $value
		 * @param $option
		 * @param $raw_value
		 *
		 * @return string
		 */
		public function sanitize_raw_values( $value, $option, $raw_value ) {
			if ( ! isset( $option['allow_raw_values'] ) ) {
				return $value;
			}
			$value = wp_kses_post( trim( $raw_value ) );
			return $value;
		}

		/**
		 * is_free.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return bool
		 */
		function is_free() {
			return true === apply_filters( 'ttt_pnwc_license_data', '', 'is_free' );
		}

		/**
		 * Locks the Pro options in the free version.
		 *
		 * @version 2.0.0
		 * @since   1.0.2
		 *
		 * @param $settings
		 *
		 * @return mixed
		 */
		public function handle_admin_license_settings( $settings ) {
			if ( ! $this->is_free() ) {
				return $settings;
			}
			foreach ( $settings as $key => $field ) {
				if ( ! empty( $field['premium_field'] ) ) {
					$settings[ $key ]['custom_attributes']['disabled'] = 'disabled'; // The browser does not send a disabled field.
				}
			}
			return $settings;
		}

		/**
		 * Get sections.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @return array
		 */
		public function get_sections() {
			$sections = array(
				''              => __( 'General', 'popup-notices-for-woocommerce' ),
				'added_to_cart' => __( 'Added to cart', 'popup-notices-for-woocommerce' ),
				'messages'      => __( 'Messages', 'popup-notices-for-woocommerce' ),
				'style'         => __( 'Style and sound', 'popup-notices-for-woocommerce' ),
				'compatibility' => __( 'Other plugins', 'popup-notices-for-woocommerce' ),
				'advanced'      => __( 'Advanced', 'popup-notices-for-woocommerce' ),
			);
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter.
			return apply_filters( 'woocommerce_get_sections_' . $this->id, $sections );
		}

		/**
		 * Get the pages for the "Pages" option. The free version does not need the list.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return array
		 */
		function get_page_options() {
			return $this->is_free() ? array() : wp_list_pluck( get_pages( array( 'post_status' => 'publish' ) ), 'post_title', 'ID' );
		}

		/**
		 * Get all settings that were on the General section before version 2.0.0.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return array
		 */
		function get_general_settings() {
			return apply_filters( 'ttt_pnwc_settings_general', array(

				array(
					'name' => __( 'General', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => '',
					'id'   => 'ttt_pnwc_opt_general',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_enable',
					'name' => __( 'Popups', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Show WooCommerce notices as popups', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type' => 'multiselect',
					'id' => 'ttt_pnwc_opt_allowed_device_types',
					'name' => __( 'Devices', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Leave empty to show popups on all devices.', 'popup-notices-for-woocommerce' ),
					'class' => 'wc-enhanced-select',
					'options' => array( 'mobile' => __( 'Phones', 'popup-notices-for-woocommerce' ), 'desktop' => __( 'Computers and tablets', 'popup-notices-for-woocommerce' ) ),
					'default' => array(),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_general',
				),
				array(
					'name' => __( 'Notices to show', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => __( 'Choose which WooCommerce notices customers see as a popup.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_types',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_type_error_enable',
					'name' => __( 'Errors', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Show error notices', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'For example a missing checkout field.', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_type_success_enable',
					'name' => __( 'Success', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Show success notices', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'For example "Added to your cart".', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_type_info_enable',
					'name' => __( 'Info', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Show info notices', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'For example "Have a coupon?" at the checkout. It opens a popup on each visit to the checkout.', 'popup-notices-for-woocommerce' ),
					'default' => Install::get_default( 'ttt_pnwc_opt_type_info_enable' ),
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_ajax',
					'name' => __( 'Without page reload', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Also show notices that appear without a page reload', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'For example when the cart is updated or an order cannot be placed.', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_block_notices',
					'name' => __( 'Block themes and checkout', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Also show notices of block themes and of the Cart and Checkout blocks', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_types',
				),
				array(
					'name' => __( 'Popup or corner message', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => __( 'A corner message is a small message at the edge of the screen. Customers can keep shopping without closing it.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_display_opts',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_display',
					'name' => __( 'Show notices as', 'popup-notices-for-woocommerce' ),
					'options' => array( 'popup' => __( 'Popup', 'popup-notices-for-woocommerce' ), 'corner' => __( 'Corner message', 'popup-notices-for-woocommerce' ) ),
					'default' => 'popup',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_display_error',
					'name' => __( 'Errors', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'options' => array( '' => __( 'Same as above', 'popup-notices-for-woocommerce' ), 'popup' => __( 'Popup', 'popup-notices-for-woocommerce' ), 'corner' => __( 'Corner message', 'popup-notices-for-woocommerce' ) ),
					'default' => '',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_display_success',
					'name' => __( 'Success', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'options' => array( '' => __( 'Same as above', 'popup-notices-for-woocommerce' ), 'popup' => __( 'Popup', 'popup-notices-for-woocommerce' ), 'corner' => __( 'Corner message', 'popup-notices-for-woocommerce' ) ),
					'default' => '',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_display_info',
					'name' => __( 'Info', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'options' => array( '' => __( 'Same as above', 'popup-notices-for-woocommerce' ), 'popup' => __( 'Popup', 'popup-notices-for-woocommerce' ), 'corner' => __( 'Corner message', 'popup-notices-for-woocommerce' ) ),
					'default' => '',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_corner_position',
					'name' => __( 'Corner', 'popup-notices-for-woocommerce' ),
					'options' => array( 'bottom-right' => __( 'Bottom right', 'popup-notices-for-woocommerce' ), 'bottom-left' => __( 'Bottom left', 'popup-notices-for-woocommerce' ), 'top-right' => __( 'Top right', 'popup-notices-for-woocommerce' ), 'top-left' => __( 'Top left', 'popup-notices-for-woocommerce' ) ),
					'default' => 'bottom-right',
				),
				array(
					'type' => 'number',
					'id' => 'ttt_pnwc_opt_corner_time',
					'name' => __( 'Hide corner messages after', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Seconds. Use 0 to keep them until the customer closes them. Error messages always stay.', 'popup-notices-for-woocommerce' ),
					'custom_attributes' => array( 'min' => 0, 'step' => 1 ),
					'default' => 6,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_display_opts',
				),
				array(
					'name' => __( 'Hide the normal notice', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => __( 'The normal notice on the page is hidden when its popup opens. If no popup opens, the notice stays visible, so customers never miss a message.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_notice_hiding',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_hide_error_enable',
					'name' => __( 'Errors', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Hide error notices on the page', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_hide_success_enable',
					'name' => __( 'Success', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Hide success notices on the page', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_hide_info_enable',
					'name' => __( 'Info', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Hide info notices on the page', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_notice_hiding',
				),
				array(
					'name' => __( 'Closing the popup', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => '',
					'id'   => 'ttt_pnwc_opt_closing',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_click_inside_close',
					'name' => __( 'Links and buttons', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Close the popup when a link or button in it is clicked', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_prevent_closing_if_clicking_out',
					'name' => __( 'Click outside', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Keep the popup open when the customer clicks next to it', 'popup-notices-for-woocommerce' ),
					'desc_tip' => sprintf(
						/* translators: %1$s: HTML attribute, %2$s: CSS class, %3$s: option name. */
						__( 'If it still closes, remove %1$s from the %2$s element in the "%3$s" option.', 'popup-notices-for-woocommerce' ),
						'<code>data-micromodal-close</code>',
						'<code>ttt-pnwc-overlay</code>',
						__( 'Popup HTML', 'popup-notices-for-woocommerce' )
					),
					'default' => 'no',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_closing',
				),
				array(
					'name' => __( 'Close by itself', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => __( 'The popup closes after some seconds.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_autoclose',
				),
				array(
					'type' => 'number',
					'id' => 'ttt_pnwc_opt_auto_close_time',
					'name' => __( 'Close after', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Seconds. Leave empty to keep the popup open.', 'popup-notices-for-woocommerce' ),
					'custom_attributes' => array( 'min' => 0 ),
					'default' => '',
				),
				array(
					'type' => 'multiselect',
					'id' => 'ttt_pnwc_opt_auto_close_types',
					'name' => __( 'Only for', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Only popups with one of these notices close by themselves. Leave empty for all.', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'Tip: leave errors out, so customers have time to read them.', 'popup-notices-for-woocommerce' ),
					'class' => 'wc-enhanced-select',
					'options' => array( 'error' => __( 'Error', 'popup-notices-for-woocommerce' ), 'success' => __( 'Success', 'popup-notices-for-woocommerce' ), 'info' => __( 'Info', 'popup-notices-for-woocommerce' ) ),
					'default' => Install::get_default( 'ttt_pnwc_opt_auto_close_types' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_autoclose',
				),
				array(
					'name' => __( 'Added to cart popup', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => __( 'Shows the product with its photo, the next steps and more products after a customer adds something to the cart.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_atc_popup',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_atc_popup_enable',
					'name' => __( 'Added to cart popup', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Show the product in the popup', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'Works with and without page reload, and with block themes.', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_atc_popup_title',
					'name' => __( 'Title', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Leave empty for "Added to your cart".', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_atc_popup_image',
					'name' => __( 'Product', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Photo', 'popup-notices-for-woocommerce' ),
					'checkboxgroup' => 'start',
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_atc_popup_price',
					'name' => __( 'Product', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Quantity and price', 'popup-notices-for-woocommerce' ),
					'checkboxgroup' => 'end',
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_atc_popup_cart',
					'name' => __( 'Buttons', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'View cart', 'popup-notices-for-woocommerce' ),
					'checkboxgroup' => 'start',
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_atc_popup_checkout',
					'name' => __( 'Buttons', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Checkout', 'popup-notices-for-woocommerce' ),
					'checkboxgroup' => '',
					'default' => 'yes',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_atc_popup_continue',
					'name' => __( 'Buttons', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Continue shopping', 'popup-notices-for-woocommerce' ),
					'checkboxgroup' => 'end',
					'default' => 'yes',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_atc_popup_products',
					'name' => __( 'Suggested products', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Cross-sells are set on the "Linked Products" tab of each product.', 'popup-notices-for-woocommerce' ),
					'options' => array( 'no' => __( 'Do not show', 'popup-notices-for-woocommerce' ), 'cross_sells' => __( 'Cross-sells', 'popup-notices-for-woocommerce' ), 'related' => __( 'Related products', 'popup-notices-for-woocommerce' ), 'both' => __( 'Cross-sells first, then related products', 'popup-notices-for-woocommerce' ) ),
					'default' => 'cross_sells',
				),
				array(
					'type' => 'number',
					'id' => 'ttt_pnwc_opt_atc_popup_products_number',
					'name' => __( 'Number of products', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'custom_attributes' => array( 'min' => 1, 'max' => 6 ),
					'default' => 3,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_atc_popup',
				),
				array(
					'name' => __( 'Add to cart on shop pages', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => sprintf(
						/* translators: %s: link to the WooCommerce products settings page. */
						__( 'WooCommerce shows no notice when a product is <a href="%s">added to the cart from a shop page without a reload</a>. Turn the notice on here.', 'popup-notices-for-woocommerce' ),
						esc_url( admin_url( 'admin.php?page=wc-settings&tab=products' ) )
					),
					'id'   => 'ttt_pnwc_opt_ajax_add_to_cart_notice',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_ajax_add_to_cart_notice_enable',
					'name' => __( 'Notice', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Show a notice after adding to the cart from a shop page', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_ajax_add_to_cart_notice_wrapper_smart',
					'name' => __( 'Place of the notice', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Find the place automatically', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'If it does not work, turn it off and use one of the options below.', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_ajax_add_to_cart_notice_wrapper_hook',
					'name' => __( 'Action hook', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Add the place with an action hook of your theme.', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_ajax_add_to_cart_notice_wrapper_selector',
					'name' => __( 'CSS selector', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Add the place with a CSS selector.', 'popup-notices-for-woocommerce' ),
					'desc_tip' => sprintf(
						/* translators: %s: CSS selector. */
						__( 'Try %s first.', 'popup-notices-for-woocommerce' ),
						'<code>.woocommerce-notices-wrapper</code>'
					),
					'default' => '',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_ajax_add_to_cart_notice',
				),
				array(
					'name' => __( 'Ignored messages', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => __( 'These messages never open a popup. They stay on the page as normal notices.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_ignore_msg',
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_ignore_search_method',
					'name' => __( 'Compare', 'popup-notices-for-woocommerce' ),
					'options' => array( 'partial_comparison' => __( 'Part of the message', 'popup-notices-for-woocommerce' ), 'full_comparison' => __( 'The full message', 'popup-notices-for-woocommerce' ), 'regex' => __( 'Regular expression', 'popup-notices-for-woocommerce' ) ),
					'default' => Install::get_default( 'ttt_pnwc_opt_ignore_search_method' ),
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_ignore_msg_field',
					'name' => __( 'Messages to ignore', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'For "The full message", add it exactly as it is, with its HTML.', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'Add multiple messages on pro version.', 'popup-notices-for-woocommerce' ) . ' ' . __( 'Leave it empty to ignore nothing.', 'popup-notices-for-woocommerce' ),
					'allow_raw_values' => true,
					'premium_multiline_field' => true,
					'css' => 'width:100%',
					'default' => '<p></p>',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_ignore_msg_regex_f',
					'name' => __( 'Regular expression flags', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Only for "Regular expression".', 'popup-notices-for-woocommerce' ),
					'default' => 'i',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_ignore_msg',
				),
				array(
					'name' => __( 'Style', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => __( 'Colors, sizes, icons and close buttons of the popup.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_style',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_style_enabled',
					'name' => __( 'Own style', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => sprintf(
						/* translators: %s: link to the Customizer. */
						__( 'Use the style set in the <a href="%s">Customizer</a>', 'popup-notices-for-woocommerce' ),
						esc_url( add_query_arg( array( 'autofocus[panel]' => 'ttt_pnwc' ), admin_url( 'customize.php' ) ) )
					),
					'default' => 'yes',
				),
				array(
					'type' => 'textarea',
					'id' => 'ttt_pnwc_opt_modal_template',
					'name' => __( 'Popup HTML', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'The HTML of the popup. For developers.', 'popup-notices-for-woocommerce' ),
					'css' => 'min-height:223px;width:100%',
					'default' => $this->get_default_template(),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_style',
				),
				array(
					'name' => __( 'Sound', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => __( 'Play a sound when the popup opens or closes.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_audio',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_audio_enable',
					'name' => __( 'Sound', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Play sounds', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_audio_opening',
					'name' => __( 'When it opens', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Address of the sound file.', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_audio_closing',
					'name' => __( 'When it closes', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Address of the sound file.', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_audio',
				),
				array(
					'name' => __( 'Icons', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => __( 'Font Awesome is an icon set. Turn it on if you use its icons and your theme does not load it already.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_fa_opts',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_fa',
					'name' => __( 'Font Awesome', 'popup-notices-for-woocommerce' ),
					'desc' => __( 'Load Font Awesome', 'popup-notices-for-woocommerce' ),
					'default' => Install::get_default( 'ttt_pnwc_opt_fa' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_fa_opts',
				),
				array(
					'name' => __( 'Notices of other plugins', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'desc' => __( 'Show notices of other plugins and themes as popups too. Add their CSS selectors, with a comma between them. For example: .my-plugin-notice', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_other_notices',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_selectors_error',
					'name' => __( 'Errors', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_selectors_success',
					'name' => __( 'Success', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'text',
					'id' => 'ttt_pnwc_opt_selectors_info',
					'name' => __( 'Info', 'popup-notices-for-woocommerce' ),
					'default' => '',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_other_notices',
				),
				array(
					'name' => __( 'Where popups work', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => __( 'Use popups on some pages only. Leave both empty for the whole shop.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_restrictive_loading',
				),
				array(
					'type' => 'multiselect',
					'id' => 'ttt_pnwc_opt_restrictive_loading_pages',
					'name' => __( 'Pages', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'class' => 'wc-enhanced-select',
					'options' => $this->get_page_options(),
					'default' => '',
				),
				array(
					'type' => 'multiselect',
					'id' => 'ttt_pnwc_opt_restrictive_loading_conditionals',
					'name' => __( 'Types of page', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'For example all product pages.', 'popup-notices-for-woocommerce' ),
					'class' => 'wc-enhanced-select',
					'options' => apply_filters( 'ttt_pnwc_conditionals_options', array() ),
					'default' => '',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_restrictive_loading',
				),
				array(
					'name' => __( 'Repeated messages', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => __( 'Remembers messages in a cookie, so the same popup does not open again and again.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_cookie',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_cookie_enabled',
					'name' => __( 'Repeated messages', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Do not repeat a popup with the same message', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'number',
					'id' => 'ttt_pnwc_opt_cookie_time',
					'name' => __( 'Hours', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'For how long a message is remembered.', 'popup-notices-for-woocommerce' ),
					'custom_attributes' => array( 'step' => '.01' ),
					'default' => 0.5,
				),
				array(
					'type' => 'select',
					'id' => 'ttt_pnwc_opt_cookie_msg_origin',
					'name' => __( 'Messages', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'options' => array( 'static' => __( 'From a page load', 'popup-notices-for-woocommerce' ), 'dynamic' => __( 'Without page reload', 'popup-notices-for-woocommerce' ), 'all' => __( 'All', 'popup-notices-for-woocommerce' ) ),
					'default' => 'static',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_cookie',
				),
				array(
					'name' => __( 'Scrolling', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_section' => true,
					'desc' => '',
					'id'   => 'ttt_pnwc_opt_scroll',
				),
				array(
					'type' => 'checkbox',
					'id' => 'ttt_pnwc_opt_prevent_scroll',
					'name' => __( 'Scrolling', 'popup-notices-for-woocommerce' ),
					'premium_field' => true,
					'desc' => __( 'Do not scroll to the notice on the page', 'popup-notices-for-woocommerce' ),
					'desc_tip' => __( 'For notices in the cart and at the checkout that appear without a page reload.', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ttt_pnwc_opt_scroll',
				),

			) );
		}

		/**
		 * Get the cards of the general settings for one tab.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   string  $section
		 *
		 * @return array
		 */
		function get_general_settings_for_tab( $section ) {
			$settings = array();
			$tab      = '';
			foreach ( $this->get_general_settings() as $field ) {
				if ( isset( $field['type'] ) && 'title' === $field['type'] ) {
					$id  = isset( $field['id'] ) ? $field['id'] : '';
					$tab = isset( self::TABS[ $id ] ) ? self::TABS[ $id ] : '';
				}
				if ( $tab === $section ) {
					$settings[] = $field;
				}
			}
			return $settings;
		}

		/**
		 * Get settings array.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @param string $current_section Optional. Defaults to empty string.
		 *
		 * @return array Array of settings
		 */
		public function get_settings( $current_section = '' ) {
			if ( 'compatibility' === $current_section ) {
				$settings = apply_filters( 'ttt_pnwc_settings_compatibility', array(
					array(
						'name'            => __( 'Other plugins', 'popup-notices-for-woocommerce' ),
						'type'            => 'title',
						'premium_section' => true,
						'desc'            => '',
						'id'              => 'ttt_pnwc_compatibility_opts',
					),
					array(
						'name'          => __( 'Other plugins', 'popup-notices-for-woocommerce' ),
						'premium_field' => true,
						'type'          => 'checkbox',
						'desc'          => __( 'Use the options below', 'popup-notices-for-woocommerce' ),
						'id'            => 'ttt_pnwc_compatibility_section_enabled',
					),
					array(
						'type' => 'sectionend',
						'id'   => 'ttt_pnwc_compatibility_opts',
					),
					// JetWooBuilder for Elementor.
					array(
						'name'            => __( 'JetWooBuilder For Elementor', 'popup-notices-for-woocommerce' ),
						'desc'            => sprintf(
							/* translators: %s: plugin name. */
							__( 'Options for the %s plugin.', 'popup-notices-for-woocommerce' ),
							sprintf( '<a href="%s" target="_blank">%s</a>', 'https://crocoblock.com/plugins/jetwoobuilder/', __( 'JetWooBuilder For Elementor', 'popup-notices-for-woocommerce' ) )
						),
						'type'            => 'title',
						'id'              => 'ttt_pnwc_comp_jetwoobuilder_opts',
					),
					array(
						'name'          => __( 'AJAX add to cart', 'popup-notices-for-woocommerce' ),
						'type'          => 'checkbox',
						'premium_field' => true,
						'desc'          => __( 'Show the notice when a product is added without a page reload', 'popup-notices-for-woocommerce' ),
						'desc_tip'      => __( 'Needs the notice of "Add to cart on shop pages" on the "Added to cart" tab.', 'popup-notices-for-woocommerce' ),
						'id'            => 'ttt_pnwc_comp_jetwoobuilder_detect_ajax_add_to_cart',
					),
					array(
						'type' => 'sectionend',
						'id'   => 'ttt_pnwc_comp_jetwoobuilder_opts',
					),
					// YITH Points and Rewards.
					array(
						'name' => __( 'YITH WooCommerce Points and Rewards', 'popup-notices-for-woocommerce' ),
						'desc' => sprintf(
							/* translators: %s: plugin name. */
							__( 'Options for the %s plugin.', 'popup-notices-for-woocommerce' ),
							sprintf( '<a href="%s" target="_blank">%s</a>', 'https://yithemes.com/themes/plugins/yith-woocommerce-points-and-rewards/', __( 'YITH WooCommerce Points and Rewards', 'popup-notices-for-woocommerce' ) )
						),
						'type' => 'title',
						'id'   => 'ttt_pnwc_comp_yithpar_opts',
					),
					array(
						'name'          => __( 'Discount', 'popup-notices-for-woocommerce' ),
						'type'          => 'checkbox',
						'premium_field' => true,
						'desc'          => __( 'Let customers use their points in the popup', 'popup-notices-for-woocommerce' ),
						'id'            => 'ttt_pnwc_comp_yithpar_enable_discount_in_popup',
					),
					array(
						'type' => 'sectionend',
						'id'   => 'ttt_pnwc_comp_yithpar_opts',
					),
				) );
				$settings = array_merge( $this->get_general_settings_for_tab( $current_section ), $settings );
			} elseif ( 'messages' === $current_section ) {
				$settings = apply_filters( 'ttt_pnwc_settings_messages', array(
				array(
					'name' => __( 'Change messages', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_info' => true,
					'desc' => __( 'Change WooCommerce messages, add content before or after them, or remove them.', 'popup-notices-for-woocommerce' ),
					'id'   => 'ttt_pnwc_opt_message_customization',
				),
				array(
					'type'    => 'checkbox',
					'premium_field' => true,
					'id'      => 'ttt_pnwc_opt_message_customization_enable',
					'name'    => __( 'Change messages', 'popup-notices-for-woocommerce' ),
					'desc'    => __( 'Use the changed messages below', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type'    => 'checkbox',
					'premium_field' => true,
					'id'      => 'ttt_pnwc_opt_message_customization_smart_content',
					'name'    => __( 'Added content', 'popup-notices-for-woocommerce' ),
					'desc'    => __( 'Show added content only in the popup, not in the notice on the page', 'popup-notices-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'type'    => 'checkbox',
					'premium_field' => true,
					'id'      => 'ttt_pnwc_opt_message_customization_shortcodes',
					'name'    => __( 'Shortcodes', 'popup-notices-for-woocommerce' ),
					'desc'    => __( 'Run shortcodes in new messages and added content', 'popup-notices-for-woocommerce' ),
					'checkboxgroup' => 'start',
					'default' => 'yes',
				),
				array(
					'type'          => 'checkbox',
					'premium_field' => true,
					'id'            => 'ttt_pnwc_opt_message_customization_shortcodes_original_content',
					'name'          => __( 'Allow Shortcodes', 'popup-notices-for-woocommerce' ),
					'desc'          => __( 'Run shortcodes in original messages', 'popup-notices-for-woocommerce' ),
						'desc_tip'      => sprintf(
							/* translators: %1$s: shortcode name, %2$s: shortcode usage example. */
							__( 'The %1$s shortcode finds messages with changing parts, like a product name. For example: %2$s.', 'popup-notices-for-woocommerce' ),
							'<code>' . '[ttt_pnwc_get_message]' . '</code>',
							'<code>' . '[ttt_pnwc_get_message filter="wc_add_to_cart_message_html"]' . '</code>'
						),
					'checkboxgroup' => 'end',
					'default'       => 'yes',
				),
				array(
					'type'    => 'checkbox',
					'premium_field' => true,
					'id'      => 'ttt_pnwc_opt_message_customization_gettext',
					'name'    => __( 'Translated texts', 'popup-notices-for-woocommerce' ),
					'desc'    => __( 'Also look for the message in translated texts', 'popup-notices-for-woocommerce' ),
					'desc_tip'=> __( 'Turn it on only if a message does not change without it. It is slower and does not allow HTML.', 'popup-notices-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'type'    => 'text',
					'premium_field' => true,
					'id'      => 'ttt_pnwc_opt_message_customization_content_tag',
					'name'    => __( 'HTML tag', 'popup-notices-for-woocommerce' ),
					'desc'    => __( 'The HTML tag around added content.', 'popup-notices-for-woocommerce' ),
					'default' => 'div',
				),
				array(
					'type'              => 'number',
					'premium_field' => true,
					'id'                => 'ttt_pnwc_opt_message_customization_amount',
					'name'              => __( 'Number of messages', 'popup-notices-for-woocommerce' ),
					'desc'              => __( 'Save to see the fields of each message.', 'popup-notices-for-woocommerce' ),
					'custom_attributes' => array( 'min' => 1 ),
					'default'           => 1,
				),
				array(
					'type' => 'sectionend',
					'premium_section' => true,
					'id'   => 'ttt_pnwc_opt_message_customization'
				),
				array(
					'name' => __( 'Variables', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_info' => true,
					'desc' => __( 'Use these in the new message or in added content. The product variables work only in messages about a product.', 'popup-notices-for-woocommerce' ).'<br />'.$this->get_template_variables_str(),
					'id'   => 'ttt_pnwc_opt_message_variables',
				),
				array(
					'type' => 'sectionend',
					'premium_section' => true,
					'id'   => 'ttt_pnwc_opt_message_variables'
				),
				array(
					'name' => __( 'Examples', 'popup-notices-for-woocommerce' ),
					'type' => 'title',
					'premium_info' => true,
					'desc' => __( 'Examples for the original message:', 'popup-notices-for-woocommerce' ) .
					          $this->get_examples_str( array(
						          sprintf(
							          /* translators: %1$s: shortcode name, %2$s: message title, %3$s: example message. */
							          __( '%1$s finds the "%2$s" message (%3$s)', 'popup-notices-for-woocommerce' ),
							          '<code>' . '[ttt_pnwc_get_message filter="wc_add_to_cart_message_html"]' . '</code>',
							          '<strong>' . __( 'Add to cart', 'popup-notices-for-woocommerce' ) . '</strong>',
							          '<strong>' .
							          /* translators: %s: product name. */
							          __( '%s has been added to your cart.', 'woocommerce' ) . // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Text of WooCommerce.
							          '</strong>'
						          ),
						          sprintf(
							          /* translators: %1$s: shortcode name, %2$s: message title, %3$s: example message. */
							          __( '%1$s finds the "%2$s" message (%3$s)', 'popup-notices-for-woocommerce' ),
							          '<code>' . '[ttt_pnwc_get_message filter="woocommerce_cart_product_cannot_add_another_message"]' . '</code>',
							          '<strong>' . __( 'Cannot add another', 'popup-notices-for-woocommerce' ) . '</strong>',
							          '<strong>' .
							          /* translators: %s: product name. */
							          __( 'You cannot add another "%s" to your cart.', 'woocommerce' ) . // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Text of WooCommerce.
							          '</strong>'
						          )
					          ) ),
					'id'   => 'ttt_pnwc_opt_message_examples',
				),
				array(
					'type' => 'sectionend',
					'premium_section' => true,
					'id'   => 'ttt_pnwc_opt_message_examples'
				) 
				) );
				$settings = array_merge( $this->get_general_settings_for_tab( $current_section ), $settings );
			} elseif ( '' === $current_section || in_array( $current_section, self::TABS, true ) ) {
				$settings = $this->get_general_settings_for_tab( $current_section );
			} else {
				$settings = apply_filters( "ttt_pnwc_settings_{$current_section}", array() );
			}

			/**
			 * Filter MyPlugin Settings
			 *
			 * @since 1.0.0
			 *
			 * @param array $settings Array of the plugin settings
			 */
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter.
			return apply_filters( 'woocommerce_get_settings_' . $this->id, $settings, $current_section );

		}

		public function get_default_template() {
			$template_obj = new Template();
			return $template_obj->get_default_template();
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return bool
		 */
		function is_plugin_tab() {
			return 'wc-settings' === filter_input( INPUT_GET, 'page' ) && $this->id === filter_input( INPUT_GET, 'tab' );
		}

		/**
		 * enqueue_admin_files.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   string  $hook
		 */
		function enqueue_admin_files( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}
			$plugin = Core::instance();
			$file   = 'assets/css/pnwc-admin.css';
			wp_enqueue_style( 'ttt-pnwc-admin-settings', $plugin->get_plugin_url() . $file, array(), gmdate( 'ymd-Gis', filemtime( $plugin->get_plugin_dir() . $file ) ) );
			$file = 'assets/js/pnwc-admin-settings.js';
			wp_enqueue_script( 'ttt-pnwc-admin-settings', $plugin->get_plugin_url() . $file, array( 'jquery' ), gmdate( 'ymd-Gis', filemtime( $plugin->get_plugin_dir() . $file ) ), true );
		}

		/**
		 * The logo and title of the WPFactory admin menu library are not needed on this tab.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * The bar at the top: logo, name, version, links and the sections as tabs.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			global $current_section;
			$this->remove_library_title();
			$plugin  = Core::instance();
			$version = get_file_data( $plugin->plugin_info['path'], array( 'version' => 'Version' ) );
			$version = apply_filters( 'ttt_pnwc_shown_version', $version['version'] );
			?>
			<?php // The last class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="pnwc-admin-header wpfam-woocommerce-layout__header">
				<div class="pnwc-admin-header__top">
					<img src="<?php echo esc_url( $plugin->get_plugin_url() . 'assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="pnwc-admin-header__name">
						<h1><?php esc_html_e( 'Popups for WooCommerce', 'popup-notices-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'popup-notices-for-woocommerce' ), $version ) );
							?>
						</span>
					</div>
					<div class="pnwc-admin-header__links">
						<a href="<?php echo esc_url( add_query_arg( 'ttt_pnwc', 'info', home_url( '/' ) ) ); ?>" target="_blank"><?php esc_html_e( 'See an example', 'popup-notices-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/docs/popup-notices-added-to-cart-checkout/" target="_blank"><?php esc_html_e( 'Documentation', 'popup-notices-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'popup-notices-for-woocommerce' ); ?></a>
					</div>
				</div>
				<nav class="pnwc-admin-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'popup-notices-for-woocommerce' ); ?>">
					<?php foreach ( $this->get_sections() as $id => $label ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) ) ); ?>"<?php echo ( (string) $id === (string) $current_section ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<?php
		}

		/**
		 * The sections are tabs in the bar at the top.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function output_sections() {}

		/**
		 * get_pro_url.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return string
		 */
		static function get_pro_url() {
			return 'https://wpfactory.com/item/popup-notices-for-woocommerce/';
		}

		/**
		 * Output the settings, each group in a card.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function output() {
			global $current_section;
			$is_free = $this->is_free();
			$cards   = array();
			foreach ( $this->get_settings( $current_section ) as $field ) {
				if ( 'title' === $field['type'] || empty( $cards ) ) {
					$cards[] = array();
				}
				$cards[ count( $cards ) - 1 ][] = $field;
			}
			echo '<div class="pnwc-admin' . ( $is_free ? ' has-pro-box' : '' ) . '"><div class="pnwc-admin-main">';
			foreach ( $cards as $fields ) {
				$options = array_filter( $fields, function ( $field ) {
					return ! in_array( $field['type'], array( 'title', 'sectionend' ), true );
				} );
				$locked  = wp_list_filter( $options, array( 'premium_field' => true ) );
				$is_pro  = $is_free && ( ! empty( $locked ) ? count( $locked ) === count( $options ) : ! empty( $fields[0]['premium_info'] ) );
				echo '<div class="pnwc-admin-card' . ( $is_pro ? ' is-pro' : '' ) . '">';
				if ( $is_pro ) {
					$this->output_pro_head( $fields[0], ! empty( $options ) );
					$fields[0]['title'] = '';
					$fields[0]['name']  = '';
					$fields[0]['desc']  = '';
				} elseif ( $is_free ) {
					foreach ( $locked as $key => $field ) {
						$fields[ $key ]['desc'] = ( isset( $field['desc'] ) ? $field['desc'] : '' ) . $this->get_pro_badge();
					}
				}
				\WC_Admin_Settings::output_fields( $fields );
				echo '</div>';
			}
			echo '</div>';
			if ( $is_free ) {
				$this->output_pro_box();
			}
			echo '</div>';
		}

		/**
		 * get_pro_badge.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return string
		 */
		function get_pro_badge() {
			return ' <a class="pnwc-admin-pro-badge" target="_blank" href="' . esc_url( self::get_pro_url() ) . '" title="' . esc_attr__( 'You will need Popups for WooCommerce Pro for this option.', 'popup-notices-for-woocommerce' ) . '">' . esc_html__( 'Pro', 'popup-notices-for-woocommerce' ) . '</a>';
		}

		/**
		 * Title of a card with only Pro options.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   array  $title
		 * @param   bool   $has_button
		 */
		function output_pro_head( $title, $has_button = true ) {
			echo '<div class="pnwc-admin-pro-head"><div><h2>' . esc_html( $title['name'] ) . wp_kses_post( $this->get_pro_badge() ) . '</h2>';
			if ( ! empty( $title['desc'] ) ) {
				echo wp_kses_post( wpautop( $title['desc'] ) );
			}
			echo '</div>';
			if ( $has_button ) {
				echo '<a class="button" target="_blank" href="' . esc_url( self::get_pro_url() ) . '">' . esc_html__( 'Unlock with Pro', 'popup-notices-for-woocommerce' ) . '</a>';
			}
			echo '</div>';
		}

		/**
		 * "Do more with Pro" box.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		function output_pro_box() {
			$features = array(
				__( 'Added to cart popup with photo, buttons and suggested products', 'popup-notices-for-woocommerce' ),
				__( 'Popup for errors, corner message for the rest', 'popup-notices-for-woocommerce' ),
				__( 'Change, extend or remove any message', 'popup-notices-for-woocommerce' ),
				__( 'Your own colors, sizes and icons', 'popup-notices-for-woocommerce' ),
				__( 'Close popups after some seconds', 'popup-notices-for-woocommerce' ),
				__( 'Popups on chosen pages only', 'popup-notices-for-woocommerce' ),
				__( 'Sounds when a popup opens or closes', 'popup-notices-for-woocommerce' ),
			);
			echo '<div class="pnwc-admin-card pnwc-admin-pro-box"><h2>' . esc_html__( 'Do more with Pro', 'popup-notices-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( self::get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'popup-notices-for-woocommerce' ) . '</a></div>';
		}

		/**
		 * Save settings
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function save() {
			global $current_section;
			$settings = $this->get_settings( $current_section );
			if ( $this->is_free() ) {
				// Locked options are not sent. Saving them would turn them all off, also for a later switch to Pro.
				$settings = array_values( array_filter( $settings, function ( $field ) {
					return empty( $field['premium_field'] );
				} ) );
			}
			\WC_Admin_Settings::save_fields( $settings );
		}

		/**
		 * get_template_variables.
		 *
		 * @version 1.4.3
		 * @since   1.4.3
		 *
		 * @return array
		 */
		function get_template_variables() {
			return array(
				'product_id'          => __( 'Product ID', 'popup-notices-for-woocommerce' ),
				'post_title'          => __( 'Product name', 'popup-notices-for-woocommerce' ),
				'cart_permalink'      => __( 'Address of the cart', 'popup-notices-for-woocommerce' ),
				'myaccount_permalink' => __( 'Address of My account', 'popup-notices-for-woocommerce' ),
				'shop_permalink'      => __( 'Address of the shop', 'popup-notices-for-woocommerce' ),
				'checkout_permalink'  => __( 'Address of the checkout', 'popup-notices-for-woocommerce' ),
				'terms_permalink'     => __( 'Address of the terms page', 'popup-notices-for-woocommerce' ),
			);
		}

		/**
		 * get_template_variables_str.
		 *
		 * @version 1.4.3
		 * @since   1.4.3
		 *
		 * @return string
		 */
		function get_template_variables_str() {
			$variables = $this->get_template_variables();
			$output = '<ul class="ttt-pnwc-list-a">';
			foreach ($variables as $key=>$value){
				$output.='<li><strong>{{'.$key.'}}</strong>: '.$value.'</li>';
			}
			$output.='</ul>';
			return $output;
		}

		/**
		 * get_examples_str.
		 *
		 * @version 1.4.3
		 * @since   1.4.3
		 *
		 * @param $examples_array
		 *
		 * @return string
		 */
		function get_examples_str( $examples_array ) {
			$output = '<ul class="ttt-pnwc-list-a">';
			foreach ( $examples_array as $value ) {
				$output .= '<li>' . $value . '</li>';
			}
			$output .= '</ul>';
			return $output;
		}
	}
}
