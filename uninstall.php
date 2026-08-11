<?php
/**
 * Uninstall handler. Removes options. The log table is kept (audit data).
 *
 * @package CcTelegramNotify
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'cc_tgnotify_settings' );
delete_option( 'cc_tgnotify_version' );
delete_option( 'cc_tgnotify_crypto_key' );
delete_option( 'cc_tgnotify_first_success' );
delete_metadata( 'user', 0, 'cc_tgnotify_notice_dismissed', '', true );
