<?php
/**
 * Pop-up Notices for WooCommerce (TTT) - Template Class
 *
 * @version 2.0.0
 * @since   1.1.0
 * @author  WPFactory
 */

namespace WPFactory\PNWC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'WPFactory\PNWC\Template' ) ) {

	class Template {
		public function get_default_template() {
			return '<div class="ttt-pnwc-modal micromodal-slide" id="ttt-pnwc-notice" aria-hidden="true">
	<div class="ttt-pnwc-overlay" tabindex="-1" data-micromodal-close>
		<div class="ttt-pnwc-container" role="dialog" aria-modal="true" aria-labelledby="modal-1-title">
			<div class="ttt-pnwc-wrapper">
				<header class="ttt-pnwc-header">{header_content}</header>
				<div class="ttt-pnwc-content" id="modal-1-content" data-content="true"></div>
				<footer class="ttt-pnwc-footer">{footer_content}</footer>
			</div>
		</div>
	</div>
</div>';
		}

		public function replace_template_variables( $template ) {
			$template = str_replace( "{header_content}", apply_filters( 'ttt_pnwc_header_content', '<button type="button" class="ttt-pnwc-close" aria-label="' . esc_attr__( 'Close', 'popup-notices-for-woocommerce' ) . '" data-micromodal-close></button>' ), $template );
			$template = str_replace( "{footer_content}", apply_filters( 'ttt_pnwc_footer_content', '' ), $template );
			return $template;
		}

		/**
		 * Gives the dialog a name for screen readers. Saved templates point to a title that is not there.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param   string  $template
		 *
		 * @return string
		 */
		public function add_accessible_name( $template ) {
			if (
				false !== strpos( $template, 'aria-labelledby="modal-1-title"' ) &&
				false === strpos( $template, 'id="modal-1-title"' )
			) {
				$template = str_replace(
					'aria-labelledby="modal-1-title"',
					'aria-label="' . esc_attr__( 'Shop messages', 'popup-notices-for-woocommerce' ) . '"',
					$template
				);
			}
			// Saving the template removes this attribute.
			if ( false === strpos( $template, 'aria-modal=' ) ) {
				$template = str_replace( 'role="dialog"', 'role="dialog" aria-modal="true"', $template );
			}
			return $template;
		}
	}
}
