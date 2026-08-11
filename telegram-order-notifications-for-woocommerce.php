<?php
/**
 * Plugin Name: Telegram Order Notifications for WooCommerce
 * Plugin URI: https://catcode.com.ua/modules/telegram-order-notifications-for-woocommerce/
 * Description: Миттєві сповіщення у Telegram: нові замовлення WooCommerce, зміна статусу, низький залишок товару, а також заявки з форм сайту (Contact Form 7). Гнучкі шаблони повідомлень, кілька чатів і тем (topics), журнал відправок.
 * Version: 1.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: CatCode
 * Author URI: https://catcode.com.ua
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: telegram-order-notifications-for-woocommerce
 * WC requires at least: 6.0
 * WC tested up to: 10.7
 *
 * @package CcTelegramNotify
 */

defined( 'ABSPATH' ) || exit;

// Per-constant guards keep WP's activation sandbox-scrape (which includes this
// file twice) from emitting "already defined" warnings — without ever skipping
// the include/hook registration below.
defined( 'CCTG_VERSION' ) || define( 'CCTG_VERSION', '1.1.0' );
defined( 'CCTG_FILE' ) || define( 'CCTG_FILE', __FILE__ );
defined( 'CCTG_DIR' ) || define( 'CCTG_DIR', plugin_dir_path( __FILE__ ) );
defined( 'CCTG_URL' ) || define( 'CCTG_URL', plugin_dir_url( __FILE__ ) );
defined( 'CCTG_BASENAME' ) || define( 'CCTG_BASENAME', plugin_basename( __FILE__ ) );

// The wordpress.org build ships the same classes under the same namespace, so
// running both copies at once used to end in "Cannot declare class … already in
// use". Stand down instead of taking the site with us.
if ( class_exists( '\CatCode\TelegramNotify\Core\Crypto', false ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Активні дві копії Telegram-сповіщень. Залиште одну — цю або версію з каталогу WordPress.org.', 'telegram-order-notifications-for-woocommerce' ) . '</p></div>';
		}
	);
	return;
}

// Explicit, dependency-ordered includes. (An spl_autoload_register closure
// proved unreliable across SAPIs on some hosts, so we load the small class set
// directly — deterministic and fast.)
foreach (
	array(
		'includes/Core/Crypto.php',
		'includes/Core/Logger.php',
		'includes/Core/Settings.php',
		'includes/Core/Installer.php',
		'includes/Api/Client.php',
		'includes/Formatter.php',
		'includes/Notifier.php',
		'includes/Forms.php',
		'includes/Admin/SettingsPage.php',
		'includes/Admin/Notice.php',
		'includes/Core/Plugin.php',
	) as $cctg_inc
) {
	require_once CCTG_DIR . $cctg_inc;
}
unset( $cctg_inc );

register_activation_hook(
	__FILE__,
	static function () {
		require_once __DIR__ . '/includes/Core/Installer.php';
		\CatCode\TelegramNotify\Core\Installer::activate();
	}
);
register_deactivation_hook(
	__FILE__,
	static function () {
		require_once __DIR__ . '/includes/Core/Installer.php';
		\CatCode\TelegramNotify\Core\Installer::deactivate();
	}
);

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Для роботи Telegram Order Notifications for WooCommerce потрібен активний WooCommerce.', 'telegram-order-notifications-for-woocommerce' ) . '</p></div>';
				}
			);
			return;
		}
		\CatCode\TelegramNotify\Core\Plugin::instance()->boot();
	}
);
