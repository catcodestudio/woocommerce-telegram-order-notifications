<?php
/**
 * The only notice this plugin is allowed to show.
 *
 * It appears after the plugin has actually delivered something to Telegram —
 * never right after activation, when the owner is still setting things up and
 * any banner reads as noise. The module is free, so there is nothing to sell
 * here: it just asks for a review. Dismissed once → never shown again.
 *
 * @package CcTelegramNotify
 */

namespace CatCode\TelegramNotify\Admin;

defined( 'ABSPATH' ) || exit;

class Notice {

	/** Option: time of the first delivered message, 0 = nothing has happened yet. */
	public const OPTION_SUCCESS = 'cc_tgnotify_first_success';

	/** User meta: this user closed the notice. */
	public const META_DISMISSED = 'cc_tgnotify_notice_dismissed';

	/** Where a review can be left. */
	public const MODULE_URL = 'https://catcode.com.ua/modules/telegram-order-notifications-for-woocommerce/';

	public static function register(): void {
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_cc_tgnotify_dismiss_notice', array( __CLASS__, 'dismiss' ) );
		add_action( 'cc_tgnotify_sent', array( __CLASS__, 'mark_success' ) );
	}

	/** Remember that something worked. The first call wins, later ones are no-ops. */
	public static function mark_success(): void {
		if ( (int) get_option( self::OPTION_SUCCESS, 0 ) > 0 ) {
			return;
		}
		update_option( self::OPTION_SUCCESS, time(), false );
	}

	private static function should_show(): bool {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}
		if ( (int) get_option( self::OPTION_SUCCESS, 0 ) <= 0 ) {
			return false;
		}
		return ! get_user_meta( get_current_user_id(), self::META_DISMISSED, true );
	}

	public static function render(): void {
		if ( ! self::should_show() ) {
			return;
		}

		echo '<div class="notice notice-info is-dismissible cctg-notice" data-cctg-nonce="'
			. esc_attr( wp_create_nonce( 'cc_tgnotify_notice' ) ) . '"><p><strong>'
			. esc_html__( 'Telegram-сповіщення працюють.', 'telegram-order-notifications-for-woocommerce' )
			. '</strong> '
			. esc_html__( 'Модуль безкоштовний — якщо він вам підходить, залиште відгук, це допомагає його розвивати.', 'telegram-order-notifications-for-woocommerce' )
			. ' <a class="button button-small" href="' . esc_url( self::MODULE_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Залишити відгук', 'telegram-order-notifications-for-woocommerce' )
			. '</a></p></div>';

		// The notice can appear on any admin screen, including ones where our
		// styles are not printed — so "never again" travels with it.
		wp_print_inline_script_tag(
			'document.addEventListener("click",function(e){' .
			'var n=e.target.closest(".cctg-notice .notice-dismiss");if(!n)return;' .
			'var box=e.target.closest(".cctg-notice");' .
			'fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",credentials:"same-origin",' .
			'headers:{"Content-Type":"application/x-www-form-urlencoded"},' .
			'body:"action=cc_tgnotify_dismiss_notice&nonce="+encodeURIComponent(box.dataset.cctgNonce)});' .
			'});'
		);
	}

	/** Close it for good, for the current user. */
	public static function dismiss(): void {
		check_ajax_referer( 'cc_tgnotify_notice', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array(), 403 );
		}
		update_user_meta( get_current_user_id(), self::META_DISMISSED, 1 );
		wp_send_json_success();
	}
}
