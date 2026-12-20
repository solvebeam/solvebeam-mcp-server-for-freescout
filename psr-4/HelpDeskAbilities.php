<?php
/**
 * Help desk abilities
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
 * Help desk abilities class
 *
 * Abilities that return the structure of the help desk: the current user,
 * mailboxes, folders, users, tags and custom fields.
 */
final class HelpDeskAbilities {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$mailbox_id_schema = [
			'type'        => 'integer',
			'description' => \__( 'ID of the mailbox, see freescout/list-mailboxes.', 'solvebeam-mcp-server-for-freescout' ),
			'minimum'     => 1,
		];

		$mailbox_schema = [
			'type'       => 'object',
			'properties' => [
				'id'    => [ 'type' => 'integer' ],
				'name'  => [ 'type' => 'string' ],
				'email' => [ 'type' => 'string' ],
				'url'   => [ 'type' => 'string' ],
			],
		];

		$empty_input_schema = [
			'type'                 => 'object',
			'properties'           => [],
			'additionalProperties' => false,
			'default'              => [],
		];

		\wp_register_ability(
			'freescout/get-current-user',
			[
				'label'               => \__( 'Get current user', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns the FreeScout user the tools act as, which is the FreeScout user with the email address of the current WordPress user, and the IDs of the mailboxes this user can access. Use the id as assigned_to to find the conversations of the user.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => $empty_input_schema,
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'user'        => Format::user_schema(),
						'mailbox_ids' => [
							'type'  => 'array',
							'items' => [ 'type' => 'integer' ],
						],
						'url'         => [
							'type'        => 'string',
							'description' => \__( 'URL of FreeScout.', 'solvebeam-mcp-server-for-freescout' ),
						],
					],
				],
				'execute_callback'    => $this->get_current_user( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/list-mailboxes',
			[
				'label'               => \__( 'List mailboxes', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns the FreeScout mailboxes the user can access.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => $empty_input_schema,
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'mailboxes' => [
							'type'  => 'array',
							'items' => $mailbox_schema,
						],
					],
				],
				'execute_callback'    => $this->list_mailboxes( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/list-folders',
			[
				'label'               => \__( 'List folders', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns the folders of a FreeScout mailbox for the user, such as Unassigned, Mine, Assigned, Closed and Spam, with the number of (active) conversations.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'mailbox_id' ],
					'properties'           => [
						'mailbox_id' => $mailbox_id_schema,
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'folders' => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'id'           => [ 'type' => 'integer' ],
									'name'         => [ 'type' => 'string' ],
									'type'         => [
										'type'        => 'integer',
										'description' => \__( '1 Unassigned, 20 Mine, 25 Starred, 30 Drafts, 40 Assigned, 60 Closed, 80 Spam, 110 Deleted.', 'solvebeam-mcp-server-for-freescout' ),
									],
									'total_count'  => [ 'type' => 'integer' ],
									'active_count' => [ 'type' => 'integer' ],
								],
							],
						],
					],
				],
				'execute_callback'    => $this->list_folders( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/list-users',
			[
				'label'               => \__( 'List users', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns the FreeScout users (agents), for example to assign a conversation.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => \array_merge(
						[
							'email' => [
								'type'        => 'string',
								'description' => \__( 'Only the user with this email address.', 'solvebeam-mcp-server-for-freescout' ),
							],
						],
						Format::page_input_schema()
					),
					'additionalProperties' => false,
					'default'              => [],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => \array_merge(
						Format::page_schema(),
						[
							'users' => [
								'type'  => 'array',
								'items' => Format::user_schema(),
							],
						]
					),
				],
				'execute_callback'    => $this->list_users( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/list-tags',
			[
				'label'               => \__( 'List tags', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns the tags in FreeScout with the number of conversations per tag. Requires the Tags module in FreeScout.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => Format::page_input_schema(),
					'additionalProperties' => false,
					'default'              => [],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => \array_merge(
						Format::page_schema(),
						[
							'tags' => [
								'type'  => 'array',
								'items' => [
									'type'       => 'object',
									'properties' => [
										'id'   => [ 'type' => 'integer' ],
										'name' => [ 'type' => 'string' ],
										'conversations_count' => [ 'type' => 'integer' ],
									],
								],
							],
						]
					),
				],
				'execute_callback'    => $this->list_tags( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/list-custom-fields',
			[
				'label'               => \__( 'List custom fields', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns the conversation custom fields of a FreeScout mailbox, with the options of dropdown fields. Requires the Custom Fields module in FreeScout.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'mailbox_id' ],
					'properties'           => [
						'mailbox_id' => $mailbox_id_schema,
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'custom_fields' => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'id'       => [ 'type' => 'integer' ],
									'name'     => [ 'type' => 'string' ],
									'type'     => [
										'type'        => 'string',
										'description' => \__( 'singleline, multiline, dropdown, date or number.', 'solvebeam-mcp-server-for-freescout' ),
									],
									'required' => [ 'type' => 'boolean' ],
									'options'  => [
										'type'        => 'array',
										'description' => \__( 'Options of a dropdown field. Pass the id as value.', 'solvebeam-mcp-server-for-freescout' ),
										'items'       => [
											'type'       => 'object',
											'properties' => [
												'id'    => [ 'type' => 'string' ],
												'label' => [ 'type' => 'string' ],
											],
										],
									],
								],
							],
						],
					],
				],
				'execute_callback'    => $this->list_custom_fields( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);
	}

	/**
	 * Get current user.
	 *
	 * @return array<mixed>|WP_Error
	 */
	private function get_current_user(): array|WP_Error {
		return Context::execute(
			static fn( Context $context ): array => [
				'user'        => Format::user( $context->user ),
				'mailbox_ids' => $context->mailbox_ids,
				'url'         => $context->client->get_web_url( '' ),
			]
		);
	}

	/**
	 * List mailboxes.
	 *
	 * @return array<mixed>|WP_Error
	 */
	private function list_mailboxes(): array|WP_Error {
		return Context::execute(
			static function ( Context $context ): array {
				$body = $context->client->get(
					'mailboxes',
					[
						'userId'   => $context->get_user_id(),
						'pageSize' => 100,
					]
				);

				return [
					'mailboxes' => \array_map(
						static fn( array $mailbox ): array => [
							'id'    => Format::int( $mailbox['id'] ?? 0 ),
							'name'  => Format::string( $mailbox['name'] ?? '' ),
							'email' => Format::string( $mailbox['email'] ?? '' ),
							'url'   => $context->client->get_web_url( 'mailbox/' . Format::int( $mailbox['id'] ?? 0 ) ),
						],
						Client::get_embedded( $body, 'mailboxes' )
					),
				];
			}
		);
	}

	/**
	 * List folders.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function list_folders( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			static function ( Context $context ) use ( $input ): array|WP_Error {
				$mailbox_id = Format::int( $input['mailbox_id'] ?? 0 );

				if ( ! $context->can_access_mailbox( $mailbox_id ) ) {
					return Context::forbidden( \__( 'You cannot access this mailbox.', 'solvebeam-mcp-server-for-freescout' ) );
				}

				$body = $context->client->get(
					'mailboxes/' . $mailbox_id . '/folders',
					[
						'userId'   => $context->get_user_id(),
						'pageSize' => 100,
					]
				);

				return [
					'folders' => \array_map(
						static fn( array $folder ): array => [
							'id'           => Format::int( $folder['id'] ?? 0 ),
							'name'         => Format::string( $folder['name'] ?? '' ),
							'type'         => Format::int( $folder['type'] ?? 0 ),
							'total_count'  => Format::int( $folder['totalCount'] ?? 0 ),
							'active_count' => Format::int( $folder['activeCount'] ?? 0 ),
						],
						Client::get_embedded( $body, 'folders' )
					),
				];
			}
		);
	}

	/**
	 * List users.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function list_users( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			static function ( Context $context ) use ( $input ): array {
				$body = $context->client->get(
					'users',
					\array_merge(
						[
							'email' => $input['email'] ?? null,
						],
						Format::page_query( $input )
					)
				);

				return \array_merge(
					Client::get_page( $body ),
					[
						'users' => \array_map( Format::user( ... ), Client::get_embedded( $body, 'users' ) ),
					]
				);
			}
		);
	}

	/**
	 * List tags.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function list_tags( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			static function ( Context $context ) use ( $input ): array {
				$body = $context->client->get( 'tags', Format::page_query( $input ) );

				return \array_merge(
					Client::get_page( $body ),
					[
						'tags' => \array_map(
							static fn( array $tag ): array => [
								'id'                  => Format::int( $tag['id'] ?? 0 ),
								'name'                => Format::string( $tag['name'] ?? '' ),
								'conversations_count' => Format::int( $tag['counter'] ?? 0 ),
							],
							Client::get_embedded( $body, 'tags' )
						),
					]
				);
			}
		);
	}

	/**
	 * List custom fields.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function list_custom_fields( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			static function ( Context $context ) use ( $input ): array|WP_Error {
				$mailbox_id = Format::int( $input['mailbox_id'] ?? 0 );

				if ( ! $context->can_access_mailbox( $mailbox_id ) ) {
					return Context::forbidden( \__( 'You cannot access this mailbox.', 'solvebeam-mcp-server-for-freescout' ) );
				}

				$body = $context->client->get( 'mailboxes/' . $mailbox_id . '/custom_fields' );

				return [
					'custom_fields' => \array_map(
						static function ( array $field ): array {
							$options = [];

							foreach ( Format::array( $field['options'] ?? null ) as $id => $label ) {
								$options[] = [
									'id'    => (string) $id,
									'label' => Format::string( $label ),
								];
							}

							return [
								'id'       => Format::int( $field['id'] ?? 0 ),
								'name'     => Format::string( $field['name'] ?? '' ),
								'type'     => Format::string( $field['type'] ?? '' ),
								'required' => (bool) ( $field['required'] ?? false ),
								'options'  => $options,
							];
						},
						Client::get_embedded( $body, 'custom_fields' )
					),
				];
			}
		);
	}
}
