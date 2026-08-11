<?php
/**
 * Installer. Creates the log table and default options.
 *
 * @package CcTelegramNotify
 */

namespace CatCode\TelegramNotify\Core;

defined( 'ABSPATH' ) || exit;

class Installer {

	public static function activate(): void {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$log = "CREATE TABLE {$prefix}cctg_log (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			event VARCHAR(32) NOT NULL,
			chat_id VARCHAR(64) NOT NULL DEFAULT '',
			http_status SMALLINT UNSIGNED DEFAULT NULL,
			message TEXT NULL,
			success TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY order_id (order_id),
			KEY product_id (product_id),
			KEY event (event)
		) {$charset};";

		dbDelta( $log );

		if ( false === get_option( 'cc_tgnotify_settings' ) ) {
			add_option( 'cc_tgnotify_settings', self::default_settings(), '', true );
		}
		update_option( 'cc_tgnotify_version', CCTG_VERSION, false );
	}

	public static function deactivate(): void {
		if ( function_exists( 'wp_unschedule_hook' ) ) {
			wp_unschedule_hook( 'cc_tgnotify_retry_send' );
		}
	}

	public static function default_settings(): array {
		return array(
			'bot_token'           => '',
			'chat_ids'            => '',
			'notify_new_order'    => 'yes',
			'new_order_statuses'  => array( 'processing', 'on-hold' ),
			'notify_status'       => 'yes',
			'status_statuses'     => array( 'completed', 'cancelled', 'refunded' ),
			'notify_low_stock'    => 'no',
			'notify_failed'       => 'yes',
			'notify_forms'        => 'yes',
			'silent'              => 'no',
			'template_new_order'  => self::default_template( 'new_order' ),
			'template_status'     => self::default_template( 'status' ),
			'template_low_stock'  => self::default_template( 'low_stock' ),
			'template_form_lead'  => self::default_template( 'form_lead' ),
		);
	}

	/**
	 * Message templates use HTML parse mode — only <b>, <i>, <u>, <s>, <code>,
	 * <pre> and <a href> survive Telegram's parser, so keep markup to those.
	 */
	public static function default_template( string $which ): string {
		switch ( $which ) {
			case 'status':
				return "🔄 <b>Замовлення {order_number}</b>\n"
					. "Статус: {order_status_old} → <b>{order_status}</b>\n"
					. "Сума: {order_total}\n"
					. '{admin_url}';

			case 'low_stock':
				return "⚠️ <b>Низький залишок</b>\n"
					. "{product_name}\n"
					. "Артикул: {product_sku}\n"
					. 'Залишилось: <b>{stock_qty}</b>';

			case 'form_lead':
				return "📩 <b>{type}</b>\n"
					. "👤 {name}\n"
					. "📞 {phone}\n"
					. "✉️ {email}\n"
					. "📦 {product}\n"
					. "🔖 Артикул: {product_sku}\n"
					. "📝 {comment}\n"
					. "{extra}\n"
					. '{page_url}';

			case 'new_order':
			default:
				return "🛒 <b>Нове замовлення {order_number}</b>\n"
					. "👤 {customer_name}\n"
					. "📞 {customer_phone}\n"
					. "💳 {payment_method}\n"
					. "🚚 {shipping_method}\n"
					. "📍 {shipping_address}\n\n"
					. "{items}\n"
					. "💰 Разом: <b>{order_total}</b>\n"
					. "📝 {customer_note}\n"
					. '{admin_url}';
		}
	}
}
