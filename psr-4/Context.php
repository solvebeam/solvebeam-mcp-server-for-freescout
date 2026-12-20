<?php
/**
 * Context
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

use WP_Error;

/**
 * Context class
 *
 * Abilities act on behalf of the FreeScout user with the same email address
 * as the current WordPress user, and only on the conversations in the
 * mailboxes that FreeScout user can access. The FreeScout API key itself
 * gives access to everything, so this is what keeps WordPress users to what
 * they can see in FreeScout.
 */
final class Context {
	/**
	 * Construct.
	 *
	 * @param Client       $client      FreeScout API client.
	 * @param array<mixed> $user        FreeScout user.
	 * @param array<int>   $mailbox_ids IDs of the mailboxes the FreeScout user can access.
	 */
	private function __construct(
		public readonly Client $client,
		public readonly array $user,
		public readonly array $mailbox_ids
	) {
	}

	/**
	 * Get the ID of the FreeScout user.
	 *
	 * @return int
	 */
	public function get_user_id(): int {
		return Format::int( $this->user['id'] ?? 0 );
	}

	/**
	 * Check if the FreeScout user can access a mailbox.
	 *
	 * @param int $mailbox_id Mailbox ID.
	 * @return bool
	 */
	public function can_access_mailbox( int $mailbox_id ): bool {
		return \in_array( $mailbox_id, $this->mailbox_ids, true );
	}

	/**
	 * Get an error for a mailbox the FreeScout user cannot access.
	 *
	 * Uses 404 for conversations, so that it does not reveal that the conversation exists.
	 *
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 * @return WP_Error
	 */
	public static function forbidden( string $message, int $status = 403 ): WP_Error {
		return new WP_Error( 'solvebeam_freescout_forbidden', $message, [ 'status' => $status ] );
	}

	/**
	 * Run an ability callback with the context of the current user.
	 *
	 * @param \Closure(Context): (array<mixed>|WP_Error) $callback Callback.
	 * @return array<mixed>|WP_Error
	 */
	public static function execute( \Closure $callback ): array|WP_Error {
		try {
			$context = self::create();

			if ( \is_wp_error( $context ) ) {
				return $context;
			}

			return $callback( $context );
		} catch ( ApiException $e ) {
			return $e->to_wp_error();
		}
	}

	/**
	 * Create the context of the current WordPress user.
	 *
	 * The FreeScout user and mailboxes are cached for 5 minutes, so that a
	 * change in FreeScout is picked up soon.
	 *
	 * @return self|WP_Error
	 * @throws ApiException Throws an exception when the FreeScout API request fails.
	 */
	private static function create(): self|WP_Error {
		$client = Settings::get_client();

		if ( null === $client ) {
			return new WP_Error(
				'solvebeam_freescout_not_configured',
				\__( 'The FreeScout URL and API key are not configured in WordPress.', 'solvebeam-mcp-server-for-freescout' ),
				[ 'status' => 503 ]
			);
		}

		$wp_user = \wp_get_current_user();

		$email = UserProfile::get_email( $wp_user );

		if ( '' === $email ) {
			return self::forbidden( \__( 'The current WordPress user has no email address to find the FreeScout user with.', 'solvebeam-mcp-server-for-freescout' ) );
		}

		$transient = 'solvebeam_freescout_context_' . \md5( Settings::get_url() . '|' . \strtolower( $email ) );

		$cached = \get_transient( $transient );

		if ( \is_array( $cached ) && \is_array( $cached['user'] ?? null ) && \is_array( $cached['mailbox_ids'] ?? null ) ) {
			return new self( $client, $cached['user'], \array_values( \array_map( Format::int( ... ), $cached['mailbox_ids'] ) ) );
		}

		$users = Client::get_embedded( $client->get( 'users', [ 'email' => $email ] ), 'users' );

		$user = null;

		foreach ( $users as $item ) {
			if ( \is_string( $item['email'] ?? null ) && 0 === \strcasecmp( $item['email'], $email ) ) {
				$user = $item;

				break;
			}
		}

		if ( null === $user ) {
			return self::forbidden(
				\sprintf(
					/* translators: %s: email address */
					\__( 'There is no FreeScout user with the email address %s of the current WordPress user. An administrator can set the FreeScout email address on the profile of the WordPress user.', 'solvebeam-mcp-server-for-freescout' ),
					$email
				)
			);
		}

		if ( 'active' !== ( $user['status'] ?? 'active' ) ) {
			return self::forbidden( \__( 'The FreeScout user of the current WordPress user is not active.', 'solvebeam-mcp-server-for-freescout' ) );
		}

		$mailboxes = Client::get_embedded(
			$client->get(
				'mailboxes',
				[
					'userId'   => Format::int( $user['id'] ),
					'pageSize' => 100,
				]
			),
			'mailboxes'
		);

		$mailbox_ids = \array_map( static fn( array $mailbox ): int => Format::int( $mailbox['id'] ?? 0 ), $mailboxes );

		\set_transient(
			$transient,
			[
				'user'        => $user,
				'mailbox_ids' => $mailbox_ids,
			],
			5 * \MINUTE_IN_SECONDS
		);

		return new self( $client, $user, $mailbox_ids );
	}
}
