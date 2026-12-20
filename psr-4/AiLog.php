<?php
/**
 * AI log
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

/**
 * AI log class
 *
 * Stores every change made through an ability, with the WordPress user, the
 * FreeScout user and the AI provider and model. The text of notes and
 * replies is not stored, it stays in FreeScout.
 */
final class AiLog {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'init', $this->maybe_install( ... ) );
	}

	/**
	 * Get the table name.
	 *
	 * @return string
	 */
	public static function get_table(): string {
		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		return $wpdb->prefix . 'solvebeam_freescout_ai_log';
	}

	/**
	 * Create or update the table when the database version changed.
	 *
	 * @return void
	 */
	private function maybe_install(): void {
		if ( '1' === \get_option( 'solvebeam_freescout_ai_log_db_version' ) ) {
			return;
		}

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		require_once \ABSPATH . 'wp-admin/includes/upgrade.php';

		$table           = self::get_table();
		$charset_collate = $wpdb->get_charset_collate();

		\dbDelta(
			<<<SQL
			CREATE TABLE $table (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created_at datetime NOT NULL,
				ability varchar(100) NOT NULL,
				wp_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				freescout_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				conversation_id bigint(20) unsigned DEFAULT NULL,
				thread_id bigint(20) unsigned DEFAULT NULL,
				customer_id bigint(20) unsigned DEFAULT NULL,
				provider_id varchar(100) NOT NULL,
				provider_name varchar(100) NOT NULL DEFAULT '',
				model_id varchar(100) NOT NULL,
				model_name varchar(100) NOT NULL DEFAULT '',
				changes longtext NOT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at),
				KEY conversation_id (conversation_id),
				KEY customer_id (customer_id)
			) $charset_collate;
			SQL
		);

		\update_option( 'solvebeam_freescout_ai_log_db_version', '1' );
	}

	/**
	 * Add a log entry.
	 *
	 * @param string                                                                                  $ability Ability name.
	 * @param Context                                                                                 $context Context.
	 * @param array{provider_id: string, provider_name: string, model_id: string, model_name: string} $ai      AI provider and model.
	 * @param array{conversation_id?: int, thread_id?: int, customer_id?: int}                        $refs    FreeScout objects.
	 * @param array<string, mixed>                                                                    $changes Changes, without texts.
	 * @return void
	 */
	public static function add( string $ability, Context $context, array $ai, array $refs, array $changes = [] ): void {
		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$ref = static fn( string $key ): ?int => ( ( $refs[ $key ] ?? 0 ) > 0 ) ? $refs[ $key ] : null;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table, nothing to cache.
		$wpdb->insert(
			self::get_table(),
			[
				'created_at'        => \current_time( 'mysql', true ),
				'ability'           => $ability,
				'wp_user_id'        => \get_current_user_id(),
				'freescout_user_id' => $context->get_user_id(),
				'conversation_id'   => $ref( 'conversation_id' ),
				'thread_id'         => $ref( 'thread_id' ),
				'customer_id'       => $ref( 'customer_id' ),
				'provider_id'       => $ai['provider_id'],
				'provider_name'     => $ai['provider_name'],
				'model_id'          => $ai['model_id'],
				'model_name'        => $ai['model_name'],
				'changes'           => (string) \wp_json_encode( (object) $changes, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE ),
			],
			[ '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s' ]
		);
	}

	/**
	 * Get log entries, newest first.
	 *
	 * @param int $per_page        Number of entries per page.
	 * @param int $page            Page.
	 * @param int $conversation_id Only entries of this conversation, 0 for all.
	 * @return array{total: int, items: list<array<mixed>>}
	 */
	public static function query( int $per_page, int $page, int $conversation_id = 0 ): array {
		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$table  = self::get_table();
		$where  = ( $conversation_id > 0 ) ? $wpdb->prepare( 'WHERE conversation_id = %d', $conversation_id ) : '';
		$offset = ( \max( 1, $page ) - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table, $where is prepared above.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table $where" );

		$items = $wpdb->get_results(
			$wpdb->prepare(
				<<<SQL
				SELECT *
				FROM $table
				$where
				ORDER BY created_at DESC, id DESC
				LIMIT %d OFFSET %d
				SQL,
				$per_page,
				$offset
			),
			\ARRAY_A
		);
		// phpcs:enable

		return [
			'total' => $total,
			'items' => \is_array( $items ) ? \array_values( \array_filter( $items, \is_array( ... ) ) ) : [],
		];
	}
}
