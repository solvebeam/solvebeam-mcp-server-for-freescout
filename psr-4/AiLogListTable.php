<?php
/**
 * AI log list table
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

use WP_List_Table;

/**
 * AI log list table class
 */
final class AiLogListTable extends WP_List_Table {
	/**
	 * Construct.
	 */
	public function __construct() {
		parent::__construct(
			[
				'singular' => 'solvebeam_freescout_ai_log_entry',
				'plural'   => 'solvebeam_freescout_ai_log',
				'ajax'     => false,
			]
		);
	}

	/**
	 * Get the conversation ID filter from the request.
	 *
	 * @return int
	 */
	public function get_conversation_id(): int {
		$conversation_id = \filter_input( \INPUT_GET, 'conversation_id', \FILTER_VALIDATE_INT );

		return \is_int( $conversation_id ) ? \max( 0, $conversation_id ) : 0;
	}

	/**
	 * Get columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		return [
			'created_at'   => \__( 'Date', 'solvebeam-mcp-server-for-freescout' ),
			'user'         => \__( 'User', 'solvebeam-mcp-server-for-freescout' ),
			'ability'      => \__( 'Ability', 'solvebeam-mcp-server-for-freescout' ),
			'conversation' => \__( 'Conversation', 'solvebeam-mcp-server-for-freescout' ),
			'customer'     => \__( 'Customer', 'solvebeam-mcp-server-for-freescout' ),
			'ai'           => \__( 'AI', 'solvebeam-mcp-server-for-freescout' ),
			'changes'      => \__( 'Changes', 'solvebeam-mcp-server-for-freescout' ),
		];
	}

	/**
	 * Prepare items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$per_page = 50;

		$result = AiLog::query( $per_page, $this->get_pagenum(), $this->get_conversation_id() );

		$this->items = $result['items'];

		$this->_column_headers = [ $this->get_columns(), [], [] ];

		$this->set_pagination_args(
			[
				'total_items' => $result['total'],
				'per_page'    => $per_page,
			]
		);
	}

	/**
	 * No items.
	 *
	 * @return void
	 */
	public function no_items() {
		\esc_html_e( 'No changes made through AI yet.', 'solvebeam-mcp-server-for-freescout' );
	}

	/**
	 * Default column.
	 *
	 * @param array<mixed> $item        Log entry.
	 * @param string       $column_name Column name.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		$client = Settings::get_client();

		$link = static function ( string $path, string $text ) use ( $client ): string {
			if ( null === $client ) {
				return \esc_html( $text );
			}

			return \sprintf( '<a href="%s" target="_blank">%s</a>', \esc_url( $client->get_web_url( $path ) ), \esc_html( $text ) );
		};

		switch ( $column_name ) {
			case 'created_at':
				return \esc_html( \get_date_from_gmt( Format::string( $item['created_at'] ?? '' ), \__( 'Y-m-d H:i:s', 'solvebeam-mcp-server-for-freescout' ) ) );
			case 'user':
				$user = \get_userdata( Format::int( $item['wp_user_id'] ?? 0 ) );

				return \esc_html( false === $user ? '' : $user->display_name ) . '<br /><small>' . \esc_html(
					\sprintf(
						/* translators: %d: FreeScout user ID */
						\__( 'FreeScout user %d', 'solvebeam-mcp-server-for-freescout' ),
						Format::int( $item['freescout_user_id'] ?? 0 )
					)
				) . '</small>';
			case 'ability':
				return '<code>' . \esc_html( Format::string( $item['ability'] ?? '' ) ) . '</code>';
			case 'conversation':
				$conversation_id = Format::int( $item['conversation_id'] ?? 0 );

				if ( 0 === $conversation_id ) {
					return '';
				}

				$html = $link( 'conversation/' . $conversation_id . ( Format::int( $item['thread_id'] ?? 0 ) > 0 ? '#thread-' . Format::int( $item['thread_id'] ?? 0 ) : '' ), (string) $conversation_id );

				$html .= \sprintf(
					' <a href="%s" title="%s">&#9906;</a>',
					\esc_url( \add_query_arg( 'conversation_id', $conversation_id ) ),
					\esc_attr__( 'Only show this conversation', 'solvebeam-mcp-server-for-freescout' )
				);

				return $html;
			case 'customer':
				$customer_id = Format::int( $item['customer_id'] ?? 0 );

				return ( 0 === $customer_id ) ? '' : $link( 'customers/' . $customer_id . '/edit', (string) $customer_id );
			case 'ai':
				$model    = Format::string( $item['model_name'] ?? '' );
				$model_id = Format::string( $item['model_id'] ?? '' );
				$provider = Format::string( $item['provider_name'] ?? '' );

				return \sprintf(
					'<span title="%s">%s</span><br /><small>%s</small>',
					\esc_attr( $model_id ),
					\esc_html( '' === $model ? $model_id : $model ),
					\esc_html( '' === $provider ? Format::string( $item['provider_id'] ?? '' ) : $provider )
				);
			case 'changes':
				$changes = \json_decode( Format::string( $item['changes'] ?? '' ), true );

				if ( ! \is_array( $changes ) || [] === $changes ) {
					return '';
				}

				$lines = [];

				foreach ( $changes as $key => $value ) {
					$value = \is_scalar( $value ) ? (string) $value : (string) \wp_json_encode( $value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE );

					$lines[] = '<strong>' . \esc_html( (string) $key ) . '</strong>: ' . \esc_html( $value );
				}

				return \implode( '<br />', $lines );
			default:
				return '';
		}
	}
}
