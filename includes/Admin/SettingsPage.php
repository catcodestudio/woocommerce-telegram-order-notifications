<?php
/**
 * Settings page under the WooCommerce menu — native WP admin components
 * (.form-table, .nav-tab-wrapper, submit_button). Two tabs: settings + log.
 *
 * The bot token is never echoed back; an empty submit never wipes a stored one.
 *
 * @package CcTelegramNotify
 */

namespace CatCode\TelegramNotify\Admin;

use CatCode\TelegramNotify\Api\Client;
use CatCode\TelegramNotify\Core\Installer;
use CatCode\TelegramNotify\Core\Logger;
use CatCode\TelegramNotify\Core\Settings;

defined( 'ABSPATH' ) || exit;

class SettingsPage {

	private const SLUG = 'telegram-order-notifications';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_cctg_save_settings', array( $this, 'handle_save' ) );
		add_action( 'admin_post_cctg_test_message', array( $this, 'handle_test' ) );
		add_action( 'admin_post_cctg_find_chats', array( $this, 'handle_find_chats' ) );
	}

	public function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Telegram-сповіщення', 'telegram-order-notifications-for-woocommerce' ),
			__( 'Telegram-сповіщення', 'telegram-order-notifications-for-woocommerce' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap cctg-wrap">';
		echo '<h1>' . esc_html__( 'Telegram-сповіщення', 'telegram-order-notifications-for-woocommerce' ) . '</h1>';
		echo '<p class="cctg-lead">' . esc_html__( 'Миттєві повідомлення про замовлення WooCommerce у Telegram-чат, групу або тему.', 'telegram-order-notifications-for-woocommerce' ) . '</p>';

		if ( isset( $_GET['cctg_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = isset( $_GET['cctg_err'] ) ? 'notice-error' : 'notice-success'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice ' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( (string) $_GET['cctg_msg'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$base = admin_url( 'admin.php?page=' . self::SLUG );
		echo '<h2 class="nav-tab-wrapper">';
		echo '<a href="' . esc_url( $base ) . '" class="nav-tab' . ( 'log' !== $tab ? ' nav-tab-active' : '' ) . '">' . esc_html__( 'Налаштування', 'telegram-order-notifications-for-woocommerce' ) . '</a>';
		echo '<a href="' . esc_url( $base . '&tab=log' ) . '" class="nav-tab' . ( 'log' === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html__( 'Журнал', 'telegram-order-notifications-for-woocommerce' ) . '</a>';
		echo '</h2>';

		if ( 'log' === $tab ) {
			$this->render_log();
		} else {
			$this->render_settings();
		}

		$this->assets();
		echo '</div>';
	}

	private function render_settings(): void {
		$cfg       = Settings::all();
		$has_token = '' !== (string) $cfg['bot_token'];

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cctg_save_settings"/>';
		wp_nonce_field( 'cctg_save_settings' );

		// --- Connection ---------------------------------------------------
		echo '<div class="cctg-card">';
		echo '<h2>' . esc_html__( 'Підключення', 'telegram-order-notifications-for-woocommerce' ) . '</h2>';
		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row"><label for="cctg-token">' . esc_html__( 'Токен бота', 'telegram-order-notifications-for-woocommerce' ) . '</label></th><td>';
		echo '<input type="password" class="regular-text" id="cctg-token" name="bot_token" value="" autocomplete="new-password" placeholder="' . esc_attr( $has_token ? __( '•••••• збережено — введіть щоб замінити', 'telegram-order-notifications-for-woocommerce' ) : '123456789:AA...' ) . '"/>';
		echo '<p class="description">' . esc_html__( 'Створіть бота у @BotFather → /newbot і вставте отриманий токен. Зберігається у зашифрованому вигляді.', 'telegram-order-notifications-for-woocommerce' ) . ( $has_token ? ' <span class="cctg-saved">' . esc_html__( 'Токен збережено.', 'telegram-order-notifications-for-woocommerce' ) . '</span>' : '' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="cctg-chats">' . esc_html__( 'Чати для сповіщень', 'telegram-order-notifications-for-woocommerce' ) . '</label></th><td>';
		echo '<textarea id="cctg-chats" name="chat_ids" rows="4" class="large-text code" placeholder="123456789&#10;-1001234567890:42">' . esc_textarea( (string) $cfg['chat_ids'] ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'По одному на рядок: ID чату, ID групи (від’ємний) або @username каналу. Для теми у форум-групі додайте ":ID_теми" — напр. -1001234567890:42.', 'telegram-order-notifications-for-woocommerce' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Тихі повідомлення', 'telegram-order-notifications-for-woocommerce' ) . '</th><td>';
		echo '<label><input type="checkbox" name="silent" value="yes"' . checked( 'yes' === $cfg['silent'], true, false ) . '/> ' . esc_html__( 'Надсилати без звуку сповіщення', 'telegram-order-notifications-for-woocommerce' ) . '</label>';
		echo '</td></tr>';

		echo '</table></div>';

		// --- Events -------------------------------------------------------
		echo '<div class="cctg-card">';
		echo '<h2>' . esc_html__( 'Події', 'telegram-order-notifications-for-woocommerce' ) . '</h2>';
		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row">' . esc_html__( 'Нове замовлення', 'telegram-order-notifications-for-woocommerce' ) . '</th><td>';
		echo '<label class="cctg-toggle-row"><input type="checkbox" name="notify_new_order" value="yes"' . checked( 'yes' === $cfg['notify_new_order'], true, false ) . '/> ' . esc_html__( 'Повідомляти про нові замовлення', 'telegram-order-notifications-for-woocommerce' ) . '</label>';
		echo '<div class="cctg-statuses">' . $this->status_checkboxes( 'new_order_statuses', (array) $cfg['new_order_statuses'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped below.
		echo '<p class="description">' . esc_html__( 'Замовлення оголошується один раз — коли вперше потрапляє в один із позначених статусів.', 'telegram-order-notifications-for-woocommerce' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Зміна статусу', 'telegram-order-notifications-for-woocommerce' ) . '</th><td>';
		echo '<label class="cctg-toggle-row"><input type="checkbox" name="notify_status" value="yes"' . checked( 'yes' === $cfg['notify_status'], true, false ) . '/> ' . esc_html__( 'Повідомляти про зміну статусу замовлення', 'telegram-order-notifications-for-woocommerce' ) . '</label>';
		echo '<div class="cctg-statuses">' . $this->status_checkboxes( 'status_statuses', (array) $cfg['status_statuses'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped below.
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Невдала оплата', 'telegram-order-notifications-for-woocommerce' ) . '</th><td>';
		echo '<label><input type="checkbox" name="notify_failed" value="yes"' . checked( 'yes' === $cfg['notify_failed'], true, false ) . '/> ' . esc_html__( 'Повідомляти про замовлення зі статусом «Не вдалося»', 'telegram-order-notifications-for-woocommerce' ) . '</label>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Низький залишок', 'telegram-order-notifications-for-woocommerce' ) . '</th><td>';
		echo '<label><input type="checkbox" name="notify_low_stock" value="yes"' . checked( 'yes' === $cfg['notify_low_stock'], true, false ) . '/> ' . esc_html__( 'Повідомляти, коли товар досягає порогу низького залишку', 'telegram-order-notifications-for-woocommerce' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Поріг береться з WooCommerce → Налаштування → Товари → Складський облік.', 'telegram-order-notifications-for-woocommerce' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Заявки з форм', 'telegram-order-notifications-for-woocommerce' ) . '</th><td>';
		echo '<label><input type="checkbox" name="notify_forms" value="yes"' . checked( 'yes' === $cfg['notify_forms'], true, false ) . '/> ' . esc_html__( 'Повідомляти про заявки з форм сайту', 'telegram-order-notifications-for-woocommerce' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Працює з Contact Form 7, а також з будь-яким модулем, що викликає екшен catcode_lead_captured (наприклад KeyCRM Form Catcher — тоді в заявці є тип, товар і артикул).', 'telegram-order-notifications-for-woocommerce' ) . '</p>';
		echo '</td></tr>';

		echo '</table></div>';

		// --- Templates ----------------------------------------------------
		echo '<div class="cctg-card">';
		echo '<h2>' . esc_html__( 'Шаблони повідомлень', 'telegram-order-notifications-for-woocommerce' ) . '</h2>';
		echo '<table class="form-table" role="presentation">';

		$this->template_row( 'template_new_order', __( 'Нове замовлення', 'telegram-order-notifications-for-woocommerce' ), (string) $cfg['template_new_order'] );
		$this->template_row( 'template_status', __( 'Зміна статусу', 'telegram-order-notifications-for-woocommerce' ), (string) $cfg['template_status'] );
		$this->template_row( 'template_low_stock', __( 'Низький залишок', 'telegram-order-notifications-for-woocommerce' ), (string) $cfg['template_low_stock'] );
		$this->template_row( 'template_form_lead', __( 'Заявка з форми', 'telegram-order-notifications-for-woocommerce' ), (string) $cfg['template_form_lead'] );

		echo '</table>';
		echo '<p class="description">' . esc_html__( 'Доступні теги:', 'telegram-order-notifications-for-woocommerce' ) . '</p>';
		// Tag + meaning side by side: a bare list of braces tells nobody what
		// {items_count} actually prints.
		echo '<div class="cctg-tags">';
		foreach ( self::placeholders() as $tag => $desc ) {
			echo '<div><code>{' . esc_html( $tag ) . '}</code> <span>' . esc_html( $desc ) . '</span></div>';
		}
		echo '</div>';
		echo '<p class="description">' . esc_html__( 'Рядок, усі теги якого порожні, не потрапляє в повідомлення. Дозволена розмітка Telegram: <b>, <i>, <u>, <s>, <code>, <a href>.', 'telegram-order-notifications-for-woocommerce' ) . '</p>';
		echo '</div>';

		echo '<div class="cctg-actions">';
		submit_button( __( 'Зберегти налаштування', 'telegram-order-notifications-for-woocommerce' ), 'primary large', 'submit', false );
		echo '</div>';
		echo '</form>';

		// Separate forms — these actions must not save half-filled settings.
		echo '<div class="cctg-tools">';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cctg_test_message"/>';
		wp_nonce_field( 'cctg_test_message' );
		submit_button( __( 'Надіслати тестове повідомлення', 'telegram-order-notifications-for-woocommerce' ), 'secondary', 'submit', false );
		echo ' <span class="description">' . esc_html__( 'Перевіряє токен і надсилає тест у всі вказані чати.', 'telegram-order-notifications-for-woocommerce' ) . '</span>';
		echo '</form>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cctg_find_chats"/>';
		wp_nonce_field( 'cctg_find_chats' );
		submit_button( __( 'Знайти chat_id', 'telegram-order-notifications-for-woocommerce' ), 'secondary', 'submit', false );
		echo ' <span class="description">' . esc_html__( 'Напишіть боту будь-яке повідомлення (або додайте його в групу) і натисніть — покаже ID чатів.', 'telegram-order-notifications-for-woocommerce' ) . '</span>';
		echo '</form>';

		echo '</div>';
	}

	private function template_row( string $name, string $label, string $value ): void {
		echo '<tr><th scope="row"><label for="cctg-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<textarea id="cctg-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" rows="8" class="large-text code">' . esc_textarea( $value ) . '</textarea>';
		echo '</td></tr>';
	}

	/**
	 * @param string[] $selected Selected status slugs.
	 */
	private function status_checkboxes( string $name, array $selected ): string {
		$html = '';
		foreach ( wc_get_order_statuses() as $slug => $label ) {
			$short = 0 === strncmp( $slug, 'wc-', 3 ) ? substr( $slug, 3 ) : $slug;
			$html .= '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $short ) . '"'
				. checked( in_array( $short, $selected, true ), true, false ) . '/> ' . esc_html( $label ) . '</label>';
		}
		return $html;
	}

	private function render_log(): void {
		$rows = Logger::latest( 100 );

		echo '<div class="cctg-card" style="margin-top:16px">';
		echo '<h2>' . esc_html__( 'Останні відправки', 'telegram-order-notifications-for-woocommerce' ) . '</h2>';

		if ( empty( $rows ) ) {
			echo '<p>' . esc_html__( 'Подій ще немає.', 'telegram-order-notifications-for-woocommerce' ) . '</p></div>';
			return;
		}

		echo '<table class="widefat striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Дата', 'telegram-order-notifications-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Замовлення', 'telegram-order-notifications-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Подія', 'telegram-order-notifications-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Чат', 'telegram-order-notifications-for-woocommerce' ) . '</th>';
		echo '<th>HTTP</th>';
		echo '<th>' . esc_html__( 'Результат', 'telegram-order-notifications-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Повідомлення', 'telegram-order-notifications-for-woocommerce' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $r ) {
			$order_id = (int) $r['order_id'];
			$link     = $order_id > 0 ? admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $order_id ) : '';
			echo '<tr>';
			echo '<td>' . esc_html( (string) $r['created_at'] ) . '</td>';
			echo '<td>' . ( $order_id > 0 ? '<a href="' . esc_url( $link ) . '">#' . esc_html( (string) $order_id ) . '</a>' : '—' ) . '</td>';
			echo '<td>' . esc_html( (string) $r['event'] ) . '</td>';
			echo '<td><code>' . esc_html( (string) $r['chat_id'] ) . '</code></td>';
			echo '<td>' . esc_html( (string) ( $r['http_status'] ?? '—' ) ) . '</td>';
			echo '<td>' . ( $r['success'] ? '<span style="color:#1a7f37;font-weight:600">OK</span>' : '<span style="color:#a00;font-weight:600">' . esc_html__( 'Помилка', 'telegram-order-notifications-for-woocommerce' ) . '</span>' ) . '</td>';
			echo '<td><code style="font-size:11px">' . esc_html( mb_substr( (string) $r['message'], 0, 200 ) ) . '</code></td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	public function handle_save(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Немає прав', 'telegram-order-notifications-for-woocommerce' ) );
		}
		check_admin_referer( 'cctg_save_settings' );

		$current = Settings::all();

		$token = isset( $_POST['bot_token'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_POST['bot_token'] ) ) ) : '';
		if ( '' === $token ) {
			$token = (string) $current['bot_token']; // Empty submit keeps the stored token.
		}

		Settings::save(
			array(
				'bot_token'          => $token,
				'chat_ids'           => isset( $_POST['chat_ids'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['chat_ids'] ) ) : '',
				'notify_new_order'   => isset( $_POST['notify_new_order'] ) ? 'yes' : 'no',
				'new_order_statuses' => $this->posted_statuses( 'new_order_statuses' ),
				'notify_status'      => isset( $_POST['notify_status'] ) ? 'yes' : 'no',
				'status_statuses'    => $this->posted_statuses( 'status_statuses' ),
				'notify_failed'      => isset( $_POST['notify_failed'] ) ? 'yes' : 'no',
				'notify_low_stock'   => isset( $_POST['notify_low_stock'] ) ? 'yes' : 'no',
				'notify_forms'       => isset( $_POST['notify_forms'] ) ? 'yes' : 'no',
				'silent'             => isset( $_POST['silent'] ) ? 'yes' : 'no',
				'template_new_order' => $this->posted_template( 'template_new_order', 'new_order' ),
				'template_status'    => $this->posted_template( 'template_status', 'status' ),
				'template_low_stock' => $this->posted_template( 'template_low_stock', 'low_stock' ),
				'template_form_lead' => $this->posted_template( 'template_form_lead', 'form_lead' ),
			)
		);

		$this->redirect( __( 'Налаштування збережено.', 'telegram-order-notifications-for-woocommerce' ), false );
	}

	/**
	 * Unchecking everything is a legitimate choice (mute that event), so an
	 * empty list is stored as-is rather than snapped back to the defaults.
	 *
	 * @return string[]
	 */
	private function posted_statuses( string $field ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the caller.
		if ( ! isset( $_POST[ $field ] ) || ! is_array( $_POST[ $field ] ) ) {
			return array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the caller.
		$statuses = array_map( 'sanitize_key', wp_unslash( $_POST[ $field ] ) );

		return array_values( array_filter( $statuses ) );
	}

	/**
	 * Templates carry Telegram markup, so tags are kept — but only the handful
	 * Telegram itself understands. An emptied field falls back to the default
	 * rather than muting the notification silently.
	 */
	private function posted_template( string $field, string $which ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked by the caller; the value is sanitized by wp_kses() right below, which is what keeps the Telegram markup intact.
		$raw = isset( $_POST[ $field ] ) ? (string) wp_unslash( $_POST[ $field ] ) : '';
		$raw = trim(
			wp_kses(
				$raw,
				array(
					'b'    => array(),
					'i'    => array(),
					'u'    => array(),
					's'    => array(),
					'a'    => array( 'href' => array() ),
					'code' => array(),
					'pre'  => array(),
				)
			)
		);

		return '' === $raw ? Installer::default_template( $which ) : $raw;
	}

	public function handle_test(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Немає прав', 'telegram-order-notifications-for-woocommerce' ) );
		}
		check_admin_referer( 'cctg_test_message' );

		$client = new Client();
		$me     = $client->get_me();
		if ( ! $me['ok'] ) {
			/* translators: %s — error details. */
			$this->redirect( sprintf( __( 'Помилка токена: %s', 'telegram-order-notifications-for-woocommerce' ), $me['error'] ), true );
		}

		$chats = Settings::chats();
		if ( empty( $chats ) ) {
			$this->redirect( __( 'Не вказано жодного чату.', 'telegram-order-notifications-for-woocommerce' ), true );
		}

		$text = sprintf(
			/* translators: 1: line break, 2: site name, 3: line break. */
			__( '✅ <b>Тестове повідомлення</b>%1$sМагазин: %2$s%3$sTelegram-сповіщення налаштовано.', 'telegram-order-notifications-for-woocommerce' ),
			"\n",
			\CatCode\TelegramNotify\Formatter::esc( (string) get_bloginfo( 'name' ) ),
			"\n"
		);

		$sent   = 0;
		$errors = array();
		foreach ( $chats as $chat ) {
			$res = $client->send_message( (string) $chat['chat_id'], $text, (int) $chat['thread_id'] );
			Logger::log( 0, 'test', (string) $chat['chat_id'], $res['status'], $res['ok'] ? 'OK' : $res['error'], $res['ok'] );
			if ( $res['ok'] ) {
				++$sent;
			} else {
				$errors[] = $chat['chat_id'] . ': ' . $res['error'];
			}
		}

		if ( empty( $errors ) ) {
			/* translators: 1: bot username, 2: number of chats. */
			$this->redirect( sprintf( __( 'Бот @%1$s — повідомлення надіслано в %2$d чат(ів).', 'telegram-order-notifications-for-woocommerce' ), (string) ( $me['json']['result']['username'] ?? '' ), $sent ), false );
		}
		/* translators: %s — list of errors. */
		$this->redirect( sprintf( __( 'Не доставлено: %s', 'telegram-order-notifications-for-woocommerce' ), implode( '; ', $errors ) ), true );
	}

	/**
	 * Read pending updates and report the chat ids seen there, so the admin does
	 * not have to hunt for a third-party "get my id" bot.
	 */
	public function handle_find_chats(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Немає прав', 'telegram-order-notifications-for-woocommerce' ) );
		}
		check_admin_referer( 'cctg_find_chats' );

		$res = ( new Client() )->get_updates();
		if ( ! $res['ok'] ) {
			/* translators: %s — error details. */
			$this->redirect( sprintf( __( 'Помилка: %s', 'telegram-order-notifications-for-woocommerce' ), $res['error'] ), true );
		}

		$found = array();
		foreach ( (array) ( $res['json']['result'] ?? array() ) as $update ) {
			foreach ( array( 'message', 'channel_post', 'my_chat_member' ) as $key ) {
				$chat = $update[ $key ]['chat'] ?? null;
				if ( ! is_array( $chat ) || ! isset( $chat['id'] ) ) {
					continue;
				}
				$title            = (string) ( $chat['title'] ?? trim( ( $chat['first_name'] ?? '' ) . ' ' . ( $chat['last_name'] ?? '' ) ) );
				$found[ (string) $chat['id'] ] = $chat['id'] . ( '' !== $title ? ' (' . $title . ')' : '' );
			}
		}

		if ( empty( $found ) ) {
			$this->redirect( __( 'Оновлень немає. Напишіть боту повідомлення (або додайте його в групу) і спробуйте ще раз. Якщо для бота увімкнено webhook — getUpdates не працює.', 'telegram-order-notifications-for-woocommerce' ), true );
		}

		/* translators: %s — list of chat ids. */
		$this->redirect( sprintf( __( 'Знайдені чати: %s', 'telegram-order-notifications-for-woocommerce' ), implode( ', ', $found ) ), false );
	}

	/**
	 * @return array<string,string> tag => description (used as a tooltip).
	 */
	private static function placeholders(): array {
		return array(
			'order_number'     => __( 'Номер замовлення', 'telegram-order-notifications-for-woocommerce' ),
			'order_id'         => __( 'ID замовлення', 'telegram-order-notifications-for-woocommerce' ),
			'order_total'      => __( 'Сума замовлення', 'telegram-order-notifications-for-woocommerce' ),
			'order_status'     => __( 'Поточний статус', 'telegram-order-notifications-for-woocommerce' ),
			'order_status_old' => __( 'Попередній статус', 'telegram-order-notifications-for-woocommerce' ),
			'order_date'       => __( 'Дата замовлення', 'telegram-order-notifications-for-woocommerce' ),
			'items'            => __( 'Список товарів', 'telegram-order-notifications-for-woocommerce' ),
			'items_count'      => __( 'Кількість позицій', 'telegram-order-notifications-for-woocommerce' ),
			'customer_name'    => __( 'Ім’я покупця', 'telegram-order-notifications-for-woocommerce' ),
			'customer_phone'   => __( 'Телефон', 'telegram-order-notifications-for-woocommerce' ),
			'customer_email'   => __( 'Email', 'telegram-order-notifications-for-woocommerce' ),
			'customer_note'    => __( 'Коментар покупця', 'telegram-order-notifications-for-woocommerce' ),
			'payment_method'   => __( 'Спосіб оплати', 'telegram-order-notifications-for-woocommerce' ),
			'shipping_method'  => __( 'Спосіб доставки', 'telegram-order-notifications-for-woocommerce' ),
			'shipping_total'   => __( 'Вартість доставки', 'telegram-order-notifications-for-woocommerce' ),
			'billing_address'  => __( 'Адреса платника', 'telegram-order-notifications-for-woocommerce' ),
			'shipping_address' => __( 'Адреса доставки', 'telegram-order-notifications-for-woocommerce' ),
			'admin_url'        => __( 'Посилання в адмінку', 'telegram-order-notifications-for-woocommerce' ),
			'site_name'        => __( 'Назва магазину', 'telegram-order-notifications-for-woocommerce' ),
			'product_name'     => __( 'Назва товару (низький залишок)', 'telegram-order-notifications-for-woocommerce' ),
			'product_sku'      => __( 'Артикул (низький залишок)', 'telegram-order-notifications-for-woocommerce' ),
			'stock_qty'        => __( 'Залишок (низький залишок)', 'telegram-order-notifications-for-woocommerce' ),
			'type'             => __( 'Тип заявки (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'form_title'       => __( 'Назва форми (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'name'             => __( 'Ім’я (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'phone'            => __( 'Телефон (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'email'            => __( 'Email (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'comment'          => __( 'Коментар (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'product'          => __( 'Товар (заявка з форми)', 'telegram-order-notifications-for-woocommerce' ),
			'extra'            => __( 'Інші поля форми', 'telegram-order-notifications-for-woocommerce' ),
			'page_url'         => __( 'Сторінка, з якої відправлено заявку', 'telegram-order-notifications-for-woocommerce' ),
		);
	}

	private function redirect( string $msg, bool $is_error ): void {
		$url = add_query_arg(
			array_filter(
				array(
					'page'     => self::SLUG,
					'cctg_msg' => rawurlencode( $msg ),
					'cctg_err' => $is_error ? '1' : null,
				)
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Scoped styles printed only on this screen.
	 */
	private function assets(): void {
		?>
<style>
.cctg-wrap{max-width:1040px}
.cctg-wrap .cctg-lead{font-size:14px;color:#50575e;margin:.2em 0 1.2em;max-width:70ch}

.cctg-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:4px 24px 20px;margin:18px 0;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.cctg-card>h2{font-size:14px;text-transform:uppercase;letter-spacing:.04em;color:#1d2327;margin:18px 0 6px;padding:0 0 10px;border-bottom:1px solid #f0f0f1}

/* Label column stays narrow so fields do not float in the middle of nowhere. */
.cctg-card .form-table{margin-top:4px}
.cctg-card .form-table th{width:200px;padding:18px 10px 18px 0;font-weight:600;vertical-align:top;line-height:1.5}
.cctg-card .form-table td{padding:14px 0;max-width:660px}
.cctg-card .form-table input[type=text],
.cctg-card .form-table input[type=password],
.cctg-card .form-table textarea{width:100%;max-width:520px}
.cctg-card .form-table textarea.code{font-size:12px;line-height:1.6}
.cctg-card .description{margin:6px 0 0;max-width:60ch}
.cctg-card .cctg-saved{color:#1a7f37;font-weight:600}

/* Status pickers: fixed columns instead of a ragged wrap. */
.cctg-statuses{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:6px 20px;margin:10px 0 2px;padding:12px 14px;border:1px solid #f0f0f1;border-radius:6px;background:#fbfbfc}
.cctg-statuses label{display:flex;align-items:center;gap:6px;margin:0;white-space:nowrap}
.cctg-toggle-row label{font-weight:600}

/* Tag reference reads as a legend, not a wall of chips. */
.cctg-tags{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:4px 18px;margin:10px 0 4px;padding:12px 14px;border:1px solid #f0f0f1;border-radius:6px;background:#fbfbfc}
.cctg-tags code{background:transparent;padding:0;font-size:12px;color:#2271b1}
.cctg-tags span{color:#646970;font-size:12px}

.cctg-actions{position:sticky;bottom:0;background:#f0f0f1;padding:12px 0 16px;margin-top:4px}
.cctg-actions .button-large{padding:6px 28px;height:auto;font-size:14px}
.cctg-tools{display:flex;flex-wrap:wrap;gap:12px 24px;align-items:center;margin:0 0 24px}
.cctg-tools form{display:flex;align-items:center;gap:10px}
.cctg-tools .description{margin:0}
@media (max-width:782px){
	.cctg-card .form-table th{width:auto;padding-bottom:4px}
	.cctg-actions{position:static}
}
</style>
		<?php
	}
}
