<?php
/**
 * Notification event log storage helpers.
 *
 * @package CcTelegramNotify
 */

namespace CatCode\TelegramNotify\Core;

defined( 'ABSPATH' ) || exit;

class Logger {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cctg_log';
	}

	public static function log( int $order_id, string $event, string $chat_id, ?int $http, string $message, bool $success ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$wpdb->insert(
			self::table(),
			array(
				'order_id'    => $order_id,
				'event'       => $event,
				'chat_id'     => mb_substr( $chat_id, 0, 64 ),
				'http_status' => $http,
				'message'     => mb_substr( $message, 0, 2000 ),
				'success'     => $success ? 1 : 0,
				'created_at'  => current_time( 'mysql' ),
			)
		);
	}

	public static function latest( int $limit = 100 ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i ORDER BY id DESC LIMIT %d',
				self::table(),
				max( 1, $limit )
			),
			ARRAY_A
		);
		return $rows ?: array();
	}

	/**
	 * Trim the log so it never grows unbounded on busy shops.
	 */
	public static function prune( int $keep = 500 ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$cutoff = (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT id FROM %i ORDER BY id DESC LIMIT 1 OFFSET %d', self::table(), max( 1, $keep ) )
		);
		if ( $cutoff > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id <= %d', self::table(), $cutoff ) );
		}
	}
}
