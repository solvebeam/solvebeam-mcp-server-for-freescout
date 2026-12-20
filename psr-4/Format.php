<?php
/**
 * Format
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

/**
 * Format class
 *
 * Converts FreeScout API resources to the compact ability output, with
 * snake_case keys, plain text instead of HTML and links to FreeScout.
 */
final class Format {
	/**
	 * Get a string from a value.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function string( mixed $value ): string {
		return \is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Get an integer from a value.
	 *
	 * @param mixed $value Value.
	 * @return int
	 */
	public static function int( mixed $value ): int {
		return \is_numeric( $value ) ? (int) $value : 0;
	}

	/**
	 * Get an array from a value.
	 *
	 * @param mixed $value Value.
	 * @return array<mixed>
	 */
	public static function array( mixed $value ): array {
		return \is_array( $value ) ? $value : [];
	}

	/**
	 * Convert HTML from FreeScout to plain text.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function html_to_text( string $html ): string {
		$html = (string) \preg_replace( '/<br\s*\/?>/i', "\n", $html );
		$html = (string) \preg_replace( '/<\/(p|div|li|h[1-6]|tr|blockquote)>/i', "\n", $html );

		$text = \html_entity_decode( \wp_strip_all_tags( $html ), \ENT_QUOTES | \ENT_HTML5, 'UTF-8' );

		$text = (string) \preg_replace( '/[ \t]+\n/', "\n", $text );
		$text = (string) \preg_replace( '/\n{3,}/', "\n\n", $text );

		return \trim( $text );
	}

	/**
	 * Convert plain text from an AI assistant to HTML for FreeScout.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function text_to_html( string $text ): string {
		return \make_clickable( \wpautop( \esc_html( \trim( $text ) ) ) );
	}

	/**
	 * Get the full name of a person.
	 *
	 * @param array<mixed> $person FreeScout user or customer.
	 * @return string
	 */
	public static function name( array $person ): string {
		return \trim( self::string( $person['firstName'] ?? '' ) . ' ' . self::string( $person['lastName'] ?? '' ) );
	}

	/**
	 * Format a person reference, such as an assignee or the creator of a thread.
	 *
	 * @param mixed $person FreeScout user or customer.
	 * @return array{id: int, type: string, name: string, email: string}|null
	 */
	public static function person( mixed $person ): ?array {
		if ( ! \is_array( $person ) || ! \array_key_exists( 'id', $person ) ) {
			return null;
		}

		return [
			'id'    => self::int( $person['id'] ),
			'type'  => self::string( $person['type'] ?? '' ),
			'name'  => self::name( $person ),
			'email' => self::string( $person['email'] ?? '' ),
		];
	}

	/**
	 * Get the JSON schema of a person reference.
	 *
	 * @return array<string, mixed>
	 */
	public static function person_schema(): array {
		return [
			'type'       => [ 'object', 'null' ],
			'properties' => [
				'id'    => [ 'type' => 'integer' ],
				'type'  => [
					'type'        => 'string',
					'description' => \__( 'user (FreeScout agent) or customer.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'name'  => [ 'type' => 'string' ],
				'email' => [ 'type' => 'string' ],
			],
		];
	}

	/**
	 * Get the tag names of a conversation.
	 *
	 * @param array<mixed> $conversation FreeScout conversation.
	 * @return list<string>
	 */
	public static function tags( array $conversation ): array {
		$tags = Client::get_embedded( $conversation, 'tags' );

		if ( [] === $tags && \is_array( $conversation['tags'] ?? null ) ) {
			$tags = \array_values( \array_filter( $conversation['tags'], \is_array( ... ) ) );
		}

		return \array_values( \array_filter( \array_map( static fn( array $tag ): string => self::string( $tag['name'] ?? '' ), $tags ) ) );
	}

	/**
	 * Format a conversation for a list.
	 *
	 * @param Client       $client       FreeScout API client.
	 * @param array<mixed> $conversation FreeScout conversation.
	 * @return array<string, mixed>
	 */
	public static function conversation( Client $client, array $conversation ): array {
		$id = self::int( $conversation['id'] ?? 0 );

		$priority = self::array( $conversation['priority'] ?? null );
		$waiting  = self::array( $conversation['customerWaitingSince'] ?? null );

		return [
			'id'            => $id,
			'number'        => self::int( $conversation['number'] ?? 0 ),
			'url'           => $client->get_web_url( 'conversation/' . $id ),
			'subject'       => self::string( $conversation['subject'] ?? '' ),
			'preview'       => self::html_to_text( self::string( $conversation['preview'] ?? '' ) ),
			'type'          => self::string( $conversation['type'] ?? '' ),
			'status'        => self::string( $conversation['status'] ?? '' ),
			'state'         => self::string( $conversation['state'] ?? '' ),
			'priority'      => self::string( $priority['name'] ?? '' ),
			'mailbox_id'    => self::int( $conversation['mailboxId'] ?? 0 ),
			'folder_id'     => self::int( $conversation['folderId'] ?? 0 ),
			'assignee'      => self::person( $conversation['assignee'] ?? null ),
			'customer'      => self::person( $conversation['customer'] ?? null ),
			'threads_count' => self::int( $conversation['threadsCount'] ?? $conversation['threads'] ?? 0 ),
			'tags'          => self::tags( $conversation ),
			'waiting_since' => self::string( $waiting['time'] ?? '' ),
			'created_at'    => self::string( $conversation['createdAt'] ?? '' ),
			'updated_at'    => self::string( $conversation['updatedAt'] ?? '' ),
			'closed_at'     => self::string( $conversation['closedAt'] ?? '' ),
		];
	}

	/**
	 * Get the JSON schema of a conversation in a list.
	 *
	 * @return array<string, mixed>
	 */
	public static function conversation_schema(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'id'            => [
					'type'        => 'integer',
					'description' => \__( 'ID of the conversation, used by the other FreeScout tools.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'number'        => [
					'type'        => 'integer',
					'description' => \__( 'Number of the conversation as shown in FreeScout (#123), not the ID.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'url'           => [
					'type'        => 'string',
					'description' => \__( 'Link to the conversation in FreeScout.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'subject'       => [ 'type' => 'string' ],
				'preview'       => [ 'type' => 'string' ],
				'type'          => [
					'type'        => 'string',
					'description' => \__( 'email, phone or chat.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'status'        => [
					'type'        => 'string',
					'description' => \__( 'active, pending, closed or spam.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'state'         => [
					'type'        => 'string',
					'description' => \__( 'draft, published or deleted.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'priority'      => [ 'type' => 'string' ],
				'mailbox_id'    => [ 'type' => 'integer' ],
				'folder_id'     => [ 'type' => 'integer' ],
				'assignee'      => self::person_schema(),
				'customer'      => self::person_schema(),
				'threads_count' => [ 'type' => 'integer' ],
				'tags'          => [
					'type'  => 'array',
					'items' => [ 'type' => 'string' ],
				],
				'waiting_since' => [ 'type' => 'string' ],
				'created_at'    => [ 'type' => 'string' ],
				'updated_at'    => [ 'type' => 'string' ],
				'closed_at'     => [ 'type' => 'string' ],
			],
		];
	}

	/**
	 * Format a thread of a conversation.
	 *
	 * @param array<mixed> $thread FreeScout thread.
	 * @return array<string, mixed>
	 */
	public static function thread( array $thread ): array {
		$action = self::array( $thread['action'] ?? null );

		$attachments = \array_map(
			static fn( array $attachment ): array => [
				'file_name' => self::string( $attachment['fileName'] ?? '' ),
				'url'       => self::string( $attachment['fileUrl'] ?? '' ),
				'mime_type' => self::string( $attachment['mimeType'] ?? '' ),
				'size'      => self::int( $attachment['size'] ?? 0 ),
			],
			Client::get_embedded( $thread, 'attachments' )
		);

		$emails = static fn( mixed $value ): array => \array_values( \array_filter( \array_map( self::string( ... ), self::array( $value ) ) ) );

		return [
			'id'          => self::int( $thread['id'] ?? 0 ),
			'type'        => self::string( $thread['type'] ?? '' ),
			'state'       => self::string( $thread['state'] ?? '' ),
			'created_by'  => self::person( $thread['createdBy'] ?? null ),
			'created_at'  => self::string( $thread['createdAt'] ?? '' ),
			'to'          => $emails( $thread['to'] ?? null ),
			'cc'          => $emails( $thread['cc'] ?? null ),
			'bcc'         => $emails( $thread['bcc'] ?? null ),
			'action'      => self::string( $action['text'] ?? '' ),
			'text'        => self::html_to_text( self::string( $thread['body'] ?? '' ) ),
			'attachments' => $attachments,
		];
	}

	/**
	 * Get the JSON schema of a thread.
	 *
	 * @return array<string, mixed>
	 */
	public static function thread_schema(): array {
		$emails = [
			'type'  => 'array',
			'items' => [ 'type' => 'string' ],
		];

		return [
			'type'       => 'object',
			'properties' => [
				'id'          => [ 'type' => 'integer' ],
				'type'        => [
					'type'        => 'string',
					'description' => \__( 'customer (message from the customer), message (reply from an agent), note (internal note) or lineitem (action, such as a status change).', 'solvebeam-mcp-server-for-freescout' ),
				],
				'state'       => [ 'type' => 'string' ],
				'created_by'  => self::person_schema(),
				'created_at'  => [ 'type' => 'string' ],
				'to'          => $emails,
				'cc'          => $emails,
				'bcc'         => $emails,
				'action'      => [ 'type' => 'string' ],
				'text'        => [
					'type'        => 'string',
					'description' => \__( 'Text of the thread, converted from HTML to plain text.', 'solvebeam-mcp-server-for-freescout' ),
				],
				'attachments' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'file_name' => [ 'type' => 'string' ],
							'url'       => [ 'type' => 'string' ],
							'mime_type' => [ 'type' => 'string' ],
							'size'      => [ 'type' => 'integer' ],
						],
					],
				],
			],
		];
	}

	/**
	 * Format a customer.
	 *
	 * @param Client       $client   FreeScout API client.
	 * @param array<mixed> $customer FreeScout customer.
	 * @return array<string, mixed>
	 */
	public static function customer( Client $client, array $customer ): array {
		$id = self::int( $customer['id'] ?? 0 );

		$embedded = self::array( $customer['_embedded'] ?? null );

		$values = static fn( string $key ): array => \array_values(
			\array_map(
				static fn( array $item ): array => [
					'value' => self::string( $item['value'] ?? '' ),
					'type'  => self::string( $item['type'] ?? '' ),
				],
				\array_filter( self::array( $embedded[ $key ] ?? null ), \is_array( ... ) )
			)
		);

		$address = self::array( $embedded['address'] ?? null );

		$fields = \array_values(
			\array_map(
				static fn( array $field ): array => [
					'id'    => self::int( $field['id'] ?? 0 ),
					'name'  => self::string( $field['name'] ?? '' ),
					'value' => self::string( $field['text'] ?? $field['value'] ?? '' ),
				],
				\array_filter( self::array( $customer['customerFields'] ?? null ), \is_array( ... ) )
			)
		);

		return [
			'id'            => $id,
			'url'           => $client->get_web_url( 'customers/' . $id . '/edit' ),
			'first_name'    => self::string( $customer['firstName'] ?? '' ),
			'last_name'     => self::string( $customer['lastName'] ?? '' ),
			'company'       => self::string( $customer['company'] ?? '' ),
			'job_title'     => self::string( $customer['jobTitle'] ?? '' ),
			'notes'         => self::string( $customer['notes'] ?? '' ),
			'emails'        => $values( 'emails' ),
			'phones'        => $values( 'phones' ),
			'websites'      => $values( 'websites' ),
			'address'       => [
				'address' => self::string( $address['address'] ?? '' ),
				'zip'     => self::string( $address['zip'] ?? '' ),
				'city'    => self::string( $address['city'] ?? '' ),
				'state'   => self::string( $address['state'] ?? '' ),
				'country' => self::string( $address['country'] ?? '' ),
			],
			'custom_fields' => $fields,
			'created_at'    => self::string( $customer['createdAt'] ?? '' ),
			'updated_at'    => self::string( $customer['updatedAt'] ?? '' ),
		];
	}

	/**
	 * Get the JSON schema of a customer.
	 *
	 * @return array<string, mixed>
	 */
	public static function customer_schema(): array {
		$values = [
			'type'  => 'array',
			'items' => [
				'type'       => 'object',
				'properties' => [
					'value' => [ 'type' => 'string' ],
					'type'  => [ 'type' => 'string' ],
				],
			],
		];

		return [
			'type'       => 'object',
			'properties' => [
				'id'            => [ 'type' => 'integer' ],
				'url'           => [ 'type' => 'string' ],
				'first_name'    => [ 'type' => 'string' ],
				'last_name'     => [ 'type' => 'string' ],
				'company'       => [ 'type' => 'string' ],
				'job_title'     => [ 'type' => 'string' ],
				'notes'         => [ 'type' => 'string' ],
				'emails'        => $values,
				'phones'        => $values,
				'websites'      => $values,
				'address'       => [
					'type'       => 'object',
					'properties' => [
						'address' => [ 'type' => 'string' ],
						'zip'     => [ 'type' => 'string' ],
						'city'    => [ 'type' => 'string' ],
						'state'   => [ 'type' => 'string' ],
						'country' => [ 'type' => 'string' ],
					],
				],
				'custom_fields' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'id'    => [ 'type' => 'integer' ],
							'name'  => [ 'type' => 'string' ],
							'value' => [ 'type' => 'string' ],
						],
					],
				],
				'created_at'    => [ 'type' => 'string' ],
				'updated_at'    => [ 'type' => 'string' ],
			],
		];
	}

	/**
	 * Format a FreeScout user.
	 *
	 * @param array<mixed> $user FreeScout user.
	 * @return array<string, mixed>
	 */
	public static function user( array $user ): array {
		return [
			'id'        => self::int( $user['id'] ?? 0 ),
			'name'      => self::name( $user ),
			'email'     => self::string( $user['email'] ?? '' ),
			'role'      => self::string( $user['role'] ?? '' ),
			'job_title' => self::string( $user['jobTitle'] ?? '' ),
			'status'    => self::string( $user['status'] ?? '' ),
			'available' => (bool) ( $user['available'] ?? true ),
		];
	}

	/**
	 * Get the JSON schema of a FreeScout user.
	 *
	 * @return array<string, mixed>
	 */
	public static function user_schema(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'id'        => [ 'type' => 'integer' ],
				'name'      => [ 'type' => 'string' ],
				'email'     => [ 'type' => 'string' ],
				'role'      => [ 'type' => 'string' ],
				'job_title' => [ 'type' => 'string' ],
				'status'    => [ 'type' => 'string' ],
				'available' => [ 'type' => 'boolean' ],
			],
		];
	}

	/**
	 * Get the JSON schema of the page information of a list.
	 *
	 * @return array<string, mixed>
	 */
	public static function page_schema(): array {
		return [
			'page'        => [ 'type' => 'integer' ],
			'per_page'    => [ 'type' => 'integer' ],
			'total'       => [ 'type' => 'integer' ],
			'total_pages' => [ 'type' => 'integer' ],
		];
	}

	/**
	 * Get the JSON schema of the page and per_page input.
	 *
	 * @return array<string, mixed>
	 */
	public static function page_input_schema(): array {
		return [
			'page'     => [
				'type'        => 'integer',
				'description' => \__( 'Page of results to return.', 'solvebeam-mcp-server-for-freescout' ),
				'minimum'     => 1,
				'default'     => 1,
			],
			'per_page' => [
				'type'        => 'integer',
				'description' => \__( 'Maximum number of results to return.', 'solvebeam-mcp-server-for-freescout' ),
				'minimum'     => 1,
				'maximum'     => 100,
				'default'     => 20,
			],
		];
	}

	/**
	 * Get the page query parameters from the input.
	 *
	 * @param array<mixed> $input Input.
	 * @return array{page: int, pageSize: int}
	 */
	public static function page_query( array $input ): array {
		return [
			'page'     => \max( 1, self::int( $input['page'] ?? 1 ) ),
			'pageSize' => \min( 100, \max( 1, self::int( $input['per_page'] ?? 20 ) ) ),
		];
	}
}
