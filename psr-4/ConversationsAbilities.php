<?php
/**
 * Conversations abilities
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
 * Conversations abilities class
 *
 * Abilities to search and read conversations, and to add notes, replies,
 * tags and other changes on behalf of the FreeScout user of the current
 * WordPress user.
 */
final class ConversationsAbilities {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );
	}

	/**
	 * Get the meta of an ability.
	 *
	 * @param bool $is_readonly    Whether the ability only reads.
	 * @param bool $idempotent  Whether calling the ability twice has the same effect as once.
	 * @param bool $destructive Whether the ability can make changes that cannot be undone.
	 * @return array<string, mixed>
	 */
	public static function meta( bool $is_readonly, bool $idempotent, bool $destructive = false ): array {
		return [
			'show_in_rest' => true,
			'annotations'  => [
				'readonly'    => $is_readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			],
		];
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$conversation_id_schema = [
			'type'        => 'integer',
			'description' => \__( 'ID of the conversation, the id in the freescout/search-conversations output. Not the number shown in FreeScout.', 'solvebeam-mcp-server-for-freescout' ),
			'minimum'     => 1,
		];

		$status_schema = [
			'type' => 'string',
			'enum' => [ 'active', 'pending', 'closed' ],
		];

		$emails_schema = [
			'type'  => 'array',
			'items' => [
				'type'   => 'string',
				'format' => 'email',
			],
		];

		$conversation_output_schema = [
			'type'       => 'object',
			'properties' => [
				'conversation' => Format::conversation_schema(),
			],
		];

		$thread_output_schema = [
			'type'       => 'object',
			'properties' => [
				'thread_id'    => [ 'type' => 'integer' ],
				'state'        => [ 'type' => 'string' ],
				'conversation' => Format::conversation_schema(),
			],
		];

		\wp_register_ability(
			'freescout/search-conversations',
			[
				'label'               => \__( 'Search conversations', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Searches FreeScout conversations (tickets) in the mailboxes the user can access, most recently updated first. Returns active and pending conversations unless a status is passed. Use freescout/get-conversation for the messages of a conversation.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => \array_merge(
						[
							'mailbox_id'     => [
								'type'        => 'integer',
								'description' => \__( 'Only conversations in this mailbox, see freescout/list-mailboxes.', 'solvebeam-mcp-server-for-freescout' ),
								'minimum'     => 1,
							],
							'folder_id'      => [
								'type'        => 'integer',
								'description' => \__( 'Only conversations in this folder, see freescout/list-folders.', 'solvebeam-mcp-server-for-freescout' ),
								'minimum'     => 1,
							],
							'status'         => [
								'type'        => 'array',
								'description' => \__( 'Statuses to return, default active and pending.', 'solvebeam-mcp-server-for-freescout' ),
								'items'       => [
									'type' => 'string',
									'enum' => [ 'active', 'pending', 'closed', 'spam' ],
								],
								'minItems'    => 1,
							],
							'type'           => [
								'type' => 'string',
								'enum' => [ 'email', 'phone', 'chat' ],
							],
							'assigned_to'    => [
								'type'        => 'integer',
								'description' => \__( 'Only conversations assigned to this FreeScout user ID, see freescout/get-current-user and freescout/list-users.', 'solvebeam-mcp-server-for-freescout' ),
								'minimum'     => 1,
							],
							'customer_id'    => [
								'type'    => 'integer',
								'minimum' => 1,
							],
							'customer_email' => [
								'type'   => 'string',
								'format' => 'email',
							],
							'number'         => [
								'type'        => 'integer',
								'description' => \__( 'The conversation number as shown in FreeScout (#123).', 'solvebeam-mcp-server-for-freescout' ),
								'minimum'     => 1,
							],
							'subject'        => [
								'type'        => 'string',
								'description' => \__( 'Text the subject contains.', 'solvebeam-mcp-server-for-freescout' ),
							],
							'tag'            => [
								'type'        => 'string',
								'description' => \__( 'Name of a tag.', 'solvebeam-mcp-server-for-freescout' ),
							],
							'created_since'  => [
								'type'        => 'string',
								'description' => \__( 'Only conversations created since this date and time (ISO 8601, UTC, for example 2026-01-31T00:00:00Z).', 'solvebeam-mcp-server-for-freescout' ),
								'format'      => 'date-time',
							],
							'updated_since'  => [
								'type'        => 'string',
								'description' => \__( 'Only conversations updated since this date and time (ISO 8601, UTC, for example 2026-01-31T00:00:00Z).', 'solvebeam-mcp-server-for-freescout' ),
								'format'      => 'date-time',
							],
							'sort_field'     => [
								'type'    => 'string',
								'enum'    => [ 'updatedAt', 'createdAt', 'waitingSince', 'number', 'priority', 'subject', 'mailboxId' ],
								'default' => 'updatedAt',
							],
							'sort_order'     => [
								'type'    => 'string',
								'enum'    => [ 'desc', 'asc' ],
								'default' => 'desc',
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
							'conversations' => [
								'type'  => 'array',
								'items' => Format::conversation_schema(),
							],
						]
					),
				],
				'execute_callback'    => $this->search_conversations( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/get-conversation',
			[
				'label'               => \__( 'Get conversation', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns a FreeScout conversation with all its threads (customer messages, replies, internal notes and actions), newest first, and its tags and custom fields.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'conversation_id' ],
					'properties'           => [
						'conversation_id' => $conversation_id_schema,
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'conversation'  => Format::conversation_schema(),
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
						'cc'            => [
							'type'  => 'array',
							'items' => [ 'type' => 'string' ],
						],
						'threads'       => [
							'type'  => 'array',
							'items' => Format::thread_schema(),
						],
					],
				],
				'execute_callback'    => $this->get_conversation( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/create-note',
			[
				'label'               => \__( 'Create note', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Adds an internal note to a FreeScout conversation, as the FreeScout user of the current user. Notes are only visible to agents, never to the customer. The server adds a line with the AI model and provider from the ai input below the note, so the text holds only the note itself.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'conversation_id', 'text', 'ai' ],
					'properties'           => [
						'conversation_id' => $conversation_id_schema,
						'text'            => [
							'type'        => 'string',
							'description' => \__( 'Only the note itself, plain text. Blank lines separate paragraphs, URLs become links. The server adds a line like "Via Claude Opus 4.1 (Anthropic)." below the note, from the ai input. Do not add such a line or another AI signature, also when earlier notes in the conversation end with one: the server added those.', 'solvebeam-mcp-server-for-freescout' ),
							'minLength'   => 1,
						],
						'status'          => \array_merge(
							$status_schema,
							[ 'description' => \__( 'New status of the conversation, leave out to keep the status.', 'solvebeam-mcp-server-for-freescout' ) ]
						),
						'ai'              => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $thread_output_schema,
				'execute_callback'    => $this->create_note( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( false, false ),
			]
		);

		\wp_register_ability(
			'freescout/create-reply',
			[
				'label'               => \__( 'Create reply', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Adds a reply to the customer to a FreeScout conversation, as the FreeScout user of the current user. The reply is saved as a draft that the user can review and send in FreeScout. FreeScout adds the email signature of the mailbox when it sends the reply, so the text holds only the message itself. Only set send to true when the user explicitly asks to send the reply now, because then FreeScout emails it to the customer and that cannot be undone.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'conversation_id', 'text', 'ai' ],
					'properties'           => [
						'conversation_id' => $conversation_id_schema,
						'text'            => [
							'type'        => 'string',
							'description' => \__( 'Only the message to the customer, plain text. Blank lines separate paragraphs, URLs become links. When the reply is sent, FreeScout adds the email signature of the mailbox, with the name of the user, and the earlier messages of the conversation. Do not add a signature, name, job title, company or contact details, and do not quote earlier messages. Whether to end with a closing greeting: follow the earlier replies of the user in freescout/get-conversation, which show the text without the signature.', 'solvebeam-mcp-server-for-freescout' ),
							'minLength'   => 1,
						],
						'cc'              => \array_merge( $emails_schema, [ 'description' => \__( 'CC email addresses.', 'solvebeam-mcp-server-for-freescout' ) ] ),
						'bcc'             => \array_merge( $emails_schema, [ 'description' => \__( 'BCC email addresses.', 'solvebeam-mcp-server-for-freescout' ) ] ),
						'send'            => [
							'type'        => 'boolean',
							'description' => \__( 'Send the reply to the customer now instead of saving a draft. Only when the user explicitly asks for it.', 'solvebeam-mcp-server-for-freescout' ),
							'default'     => false,
						],
						'status'          => \array_merge(
							$status_schema,
							[ 'description' => \__( 'New status of the conversation when the reply is sent, default pending.', 'solvebeam-mcp-server-for-freescout' ) ]
						),
						'ai'              => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $thread_output_schema,
				'execute_callback'    => $this->create_reply( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( false, false ),
			]
		);

		\wp_register_ability(
			'freescout/update-conversation',
			[
				'label'               => \__( 'Update conversation', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Changes the status, assignee, mailbox, priority, subject or customer of a FreeScout conversation, as the FreeScout user of the current user. Only pass the fields the user asked to change.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'conversation_id', 'ai' ],
					'properties'           => [
						'conversation_id' => $conversation_id_schema,
						'status'          => [
							'type' => 'string',
							'enum' => [ 'active', 'pending', 'closed', 'spam' ],
						],
						'assign_to'       => [
							'type'        => 'integer',
							'description' => \__( 'FreeScout user ID to assign the conversation to, see freescout/list-users.', 'solvebeam-mcp-server-for-freescout' ),
							'minimum'     => 1,
						],
						'mailbox_id'      => [
							'type'        => 'integer',
							'description' => \__( 'Mailbox to move the conversation to.', 'solvebeam-mcp-server-for-freescout' ),
							'minimum'     => 1,
						],
						'priority'        => [
							'type'        => 'string',
							'description' => \__( 'Name or ID of a priority level of the FreeScout installation.', 'solvebeam-mcp-server-for-freescout' ),
							'minLength'   => 1,
						],
						'subject'         => [
							'type'      => 'string',
							'minLength' => 1,
						],
						'customer_id'     => [
							'type'        => 'integer',
							'description' => \__( 'Customer to link the conversation to, see freescout/search-customers.', 'solvebeam-mcp-server-for-freescout' ),
							'minimum'     => 1,
						],
						'ai'              => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $conversation_output_schema,
				'execute_callback'    => $this->update_conversation( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( false, true ),
			]
		);

		\wp_register_ability(
			'freescout/update-tags',
			[
				'label'               => \__( 'Update tags', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Adds tags to or removes tags from a FreeScout conversation, other tags stay. Tags that do not exist yet are created, see freescout/list-tags for the existing tags.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'conversation_id', 'ai' ],
					'properties'           => [
						'conversation_id' => $conversation_id_schema,
						'add'             => [
							'type'        => 'array',
							'description' => \__( 'Names of the tags to add.', 'solvebeam-mcp-server-for-freescout' ),
							'items'       => [
								'type'      => 'string',
								'minLength' => 1,
							],
						],
						'remove'          => [
							'type'        => 'array',
							'description' => \__( 'Names of the tags to remove.', 'solvebeam-mcp-server-for-freescout' ),
							'items'       => [
								'type'      => 'string',
								'minLength' => 1,
							],
						],
						'ai'              => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'tags' => [
							'type'  => 'array',
							'items' => [ 'type' => 'string' ],
						],
					],
				],
				'execute_callback'    => $this->update_tags( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( false, true ),
			]
		);

		\wp_register_ability(
			'freescout/update-custom-fields',
			[
				'label'               => \__( 'Update custom fields', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Sets custom field values of a FreeScout conversation. See freescout/list-custom-fields for the fields of the mailbox. For dropdown fields, the value is the ID of the option, not the label. Requires the Custom Fields module in FreeScout.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'conversation_id', 'custom_fields', 'ai' ],
					'properties'           => [
						'conversation_id' => $conversation_id_schema,
						'custom_fields'   => [
							'type'     => 'array',
							'items'    => [
								'type'                 => 'object',
								'required'             => [ 'id', 'value' ],
								'properties'           => [
									'id'    => [
										'type'    => 'integer',
										'minimum' => 1,
									],
									'value' => [ 'type' => 'string' ],
								],
								'additionalProperties' => false,
							],
							'minItems' => 1,
						],
						'ai'              => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'updated' => [ 'type' => 'boolean' ],
					],
				],
				'execute_callback'    => $this->update_custom_fields( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( false, true ),
			]
		);

		\wp_register_ability(
			'freescout/create-conversation',
			[
				'label'               => \__( 'Create conversation', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Creates a FreeScout conversation, as the FreeScout user of the current user. With thread_type note (default) the conversation starts with an internal note, for example to log a phone call or a task. With thread_type customer it starts with a message from the customer, without emailing anyone. With thread_type message FreeScout emails the text to the customer, which requires send set to true: only when the user explicitly asks to email the customer.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'mailbox_id', 'subject', 'text', 'ai' ],
					'properties'           => [
						'mailbox_id'     => [
							'type'    => 'integer',
							'minimum' => 1,
						],
						'subject'        => [
							'type'      => 'string',
							'minLength' => 1,
						],
						'text'           => [
							'type'        => 'string',
							'description' => \__( 'Text of the first thread, plain text. Blank lines separate paragraphs, URLs become links. With thread_type note, the server adds a line with the AI model and provider from the ai input below the note: do not add such a line. With thread_type message, FreeScout adds the email signature of the mailbox when it sends the email: do not add a signature, name or contact details.', 'solvebeam-mcp-server-for-freescout' ),
							'minLength'   => 1,
						],
						'customer_id'    => [
							'type'        => 'integer',
							'description' => \__( 'Existing customer, see freescout/search-customers. Either customer_id or customer_email is required.', 'solvebeam-mcp-server-for-freescout' ),
							'minimum'     => 1,
						],
						'customer_email' => [
							'type'        => 'string',
							'description' => \__( 'Email address of the customer, FreeScout creates the customer when it does not exist.', 'solvebeam-mcp-server-for-freescout' ),
							'format'      => 'email',
						],
						'type'           => [
							'type'        => 'string',
							'description' => \__( 'Type of conversation.', 'solvebeam-mcp-server-for-freescout' ),
							'enum'        => [ 'email', 'phone' ],
							'default'     => 'email',
						],
						'thread_type'    => [
							'type'        => 'string',
							'description' => \__( 'note: internal note. customer: message from the customer. message: email from the user to the customer.', 'solvebeam-mcp-server-for-freescout' ),
							'enum'        => [ 'note', 'customer', 'message' ],
							'default'     => 'note',
						],
						'send'           => [
							'type'        => 'boolean',
							'description' => \__( 'Required for thread_type message: confirms that the user explicitly asked to email the customer.', 'solvebeam-mcp-server-for-freescout' ),
							'default'     => false,
						],
						'status'         => $status_schema,
						'assign_to'      => [
							'type'        => 'integer',
							'description' => \__( 'FreeScout user ID to assign the conversation to.', 'solvebeam-mcp-server-for-freescout' ),
							'minimum'     => 1,
						],
						'ai'             => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $conversation_output_schema,
				'execute_callback'    => $this->create_conversation( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => self::meta( false, false ),
			]
		);
	}

	/**
	 * Get a conversation the FreeScout user can access.
	 *
	 * @param Context $context         Context.
	 * @param int     $conversation_id Conversation ID.
	 * @param string  $embed           Resources to embed.
	 * @return array<mixed>|WP_Error
	 * @throws ApiException Throws an exception when the FreeScout API request fails.
	 */
	private function fetch_conversation( Context $context, int $conversation_id, string $embed = 'tags' ): array|WP_Error {
		$conversation = $context->client->get( 'conversations/' . $conversation_id, [ 'embed' => $embed ] );

		if ( ! $context->can_access_mailbox( Format::int( $conversation['mailboxId'] ?? 0 ) ) ) {
			return Context::forbidden(
				\sprintf(
					/* translators: %d: conversation ID */
					\__( 'Conversation %d does not exist or is in a mailbox you cannot access.', 'solvebeam-mcp-server-for-freescout' ),
					$conversation_id
				),
				404
			);
		}

		return $conversation;
	}

	/**
	 * Search conversations.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function search_conversations( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			function ( Context $context ) use ( $input ): array|WP_Error {
				$mailbox_ids = $context->mailbox_ids;

				if ( \array_key_exists( 'mailbox_id', $input ) ) {
					$mailbox_id = Format::int( $input['mailbox_id'] );

					if ( ! $context->can_access_mailbox( $mailbox_id ) ) {
						return Context::forbidden( \__( 'You cannot access this mailbox.', 'solvebeam-mcp-server-for-freescout' ) );
					}

					$mailbox_ids = [ $mailbox_id ];
				}

				if ( [] === $mailbox_ids ) {
					return [
						'page'          => 1,
						'per_page'      => 0,
						'total'         => 0,
						'total_pages'   => 0,
						'conversations' => [],
					];
				}

				$status = \is_array( $input['status'] ?? null ) ? $input['status'] : [ 'active', 'pending' ];

				$body = $context->client->get(
					'conversations',
					\array_merge(
						[
							'embed'         => 'tags',
							'mailboxId'     => \implode( ',', $mailbox_ids ),
							'folderId'      => $input['folder_id'] ?? null,
							'status'        => \implode( ',', \array_map( Format::string( ... ), $status ) ),
							'type'          => $input['type'] ?? null,
							'assignedTo'    => $input['assigned_to'] ?? null,
							'customerId'    => $input['customer_id'] ?? null,
							'customerEmail' => $input['customer_email'] ?? null,
							'number'        => $input['number'] ?? null,
							'subject'       => $input['subject'] ?? null,
							'tag'           => $input['tag'] ?? null,
							'createdSince'  => $input['created_since'] ?? null,
							'updatedSince'  => $input['updated_since'] ?? null,
							'sortField'     => $input['sort_field'] ?? 'updatedAt',
							'sortOrder'     => $input['sort_order'] ?? 'desc',
						],
						Format::page_query( $input )
					)
				);

				$conversations = \array_map(
					static fn( array $conversation ): array => Format::conversation( $context->client, $conversation ),
					Client::get_embedded( $body, 'conversations' )
				);

				return \array_merge(
					Client::get_page( $body ),
					[
						'conversations' => $conversations,
					]
				);
			}
		);
	}

	/**
	 * Get conversation.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function get_conversation( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			function ( Context $context ) use ( $input ): array|WP_Error {
				$conversation = $this->fetch_conversation( $context, Format::int( $input['conversation_id'] ?? 0 ), 'threads,tags' );

				if ( \is_wp_error( $conversation ) ) {
					return $conversation;
				}

				$custom_fields = \array_values(
					\array_map(
						static fn( array $field ): array => [
							'id'    => Format::int( $field['id'] ?? 0 ),
							'name'  => Format::string( $field['name'] ?? '' ),
							'value' => Format::string( $field['text'] ?? $field['value'] ?? '' ),
						],
						\array_filter( Format::array( $conversation['customFields'] ?? null ), \is_array( ... ) )
					)
				);

				return [
					'conversation'  => Format::conversation( $context->client, $conversation ),
					'custom_fields' => $custom_fields,
					'cc'            => \array_values( \array_filter( \array_map( Format::string( ... ), Format::array( $conversation['cc'] ?? null ) ) ) ),
					'threads'       => \array_map( Format::thread( ... ), Client::get_embedded( $conversation, 'threads' ) ),
				];
			}
		);
	}

	/**
	 * Create a thread and return the output.
	 *
	 * @param Context                                                                                 $context         Context.
	 * @param int                                                                                     $conversation_id Conversation ID.
	 * @param array<string, mixed>                                                                    $thread          Thread.
	 * @param string                                                                                  $ability         Ability name, for the AI log.
	 * @param array{provider_id: string, provider_name: string, model_id: string, model_name: string} $ai              AI provider and model.
	 * @param array<string, mixed>                                                                    $changes         Changes, for the AI log.
	 * @return array<mixed>|WP_Error
	 * @throws ApiException Throws an exception when the FreeScout API request fails.
	 */
	private function create_thread( Context $context, int $conversation_id, array $thread, string $ability, array $ai, array $changes ): array|WP_Error {
		$conversation = $this->fetch_conversation( $context, $conversation_id );

		if ( \is_wp_error( $conversation ) ) {
			return $conversation;
		}

		$thread_id = $context->client->post( 'conversations/' . $conversation_id . '/threads', $thread );

		AiLog::add(
			$ability,
			$context,
			$ai,
			[
				'conversation_id' => $conversation_id,
				'thread_id'       => $thread_id,
			],
			$changes
		);

		AiAttribution::tag_conversation( $context, $conversation_id, Format::tags( $conversation ) );

		$conversation = $context->client->get( 'conversations/' . $conversation_id, [ 'embed' => 'tags' ] );

		return [
			'thread_id'    => $thread_id,
			'state'        => Format::string( $thread['state'] ?? 'published' ),
			'conversation' => Format::conversation( $context->client, $conversation ),
		];
	}

	/**
	 * Create note.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function create_note( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$thread = [
					'type' => 'note',
					'text' => Format::text_to_html( Format::string( $input['text'] ?? '' ) ) . AiAttribution::get_note_html( $ai ),
					'user' => $context->get_user_id(),
				];

				$changes = [];

				if ( \array_key_exists( 'status', $input ) ) {
					$thread['status']  = Format::string( $input['status'] );
					$changes['status'] = $thread['status'];
				}

				return $this->create_thread( $context, Format::int( $input['conversation_id'] ?? 0 ), $thread, 'freescout/create-note', $ai, $changes );
			}
		);
	}

	/**
	 * Create reply.
	 *
	 * The AI attribution is not added to the text, because it would end up in
	 * the email to the customer. It is stored in the AI log.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function create_reply( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$send = true === ( $input['send'] ?? false );

				$thread = [
					'type'  => 'message',
					'text'  => Format::text_to_html( Format::string( $input['text'] ?? '' ) ),
					'user'  => $context->get_user_id(),
					'state' => $send ? 'published' : 'draft',
				];

				foreach ( [ 'cc', 'bcc' ] as $key ) {
					if ( \is_array( $input[ $key ] ?? null ) && [] !== $input[ $key ] ) {
						$thread[ $key ] = \array_values( \array_map( Format::string( ... ), $input[ $key ] ) );
					}
				}

				if ( $send && \array_key_exists( 'status', $input ) ) {
					$thread['status'] = Format::string( $input['status'] );
				}

				$changes = \array_intersect_key( $thread, \array_flip( [ 'state', 'status' ] ) );

				return $this->create_thread( $context, Format::int( $input['conversation_id'] ?? 0 ), $thread, 'freescout/create-reply', $ai, $changes );
			}
		);
	}

	/**
	 * Update conversation.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function update_conversation( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$conversation_id = Format::int( $input['conversation_id'] ?? 0 );

				$conversation = $this->fetch_conversation( $context, $conversation_id );

				if ( \is_wp_error( $conversation ) ) {
					return $conversation;
				}

				if ( \array_key_exists( 'mailbox_id', $input ) && ! $context->can_access_mailbox( Format::int( $input['mailbox_id'] ) ) ) {
					return Context::forbidden( \__( 'You cannot move the conversation to a mailbox you cannot access.', 'solvebeam-mcp-server-for-freescout' ) );
				}

				$keys = [
					'status'      => 'status',
					'assign_to'   => 'assignTo',
					'mailbox_id'  => 'mailboxId',
					'priority'    => 'priority',
					'subject'     => 'subject',
					'customer_id' => 'customerId',
				];

				$changes = [];

				foreach ( $keys as $key => $api_key ) {
					if ( \array_key_exists( $key, $input ) ) {
						$changes[ $api_key ] = $input[ $key ];
					}
				}

				if ( [] === $changes ) {
					return new WP_Error(
						'solvebeam_freescout_no_changes',
						\__( 'Pass at least one field to change.', 'solvebeam-mcp-server-for-freescout' ),
						[ 'status' => 400 ]
					);
				}

				$context->client->put( 'conversations/' . $conversation_id, \array_merge( [ 'byUser' => $context->get_user_id() ], $changes ) );

				AiLog::add( 'freescout/update-conversation', $context, $ai, [ 'conversation_id' => $conversation_id ], $changes );

				AiAttribution::tag_conversation( $context, $conversation_id, Format::tags( $conversation ) );

				$conversation = $context->client->get( 'conversations/' . $conversation_id, [ 'embed' => 'tags' ] );

				return [
					'conversation' => Format::conversation( $context->client, $conversation ),
				];
			}
		);
	}

	/**
	 * Update tags.
	 *
	 * The FreeScout API replaces all tags of a conversation, so the current
	 * tags are read first.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function update_tags( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$conversation_id = Format::int( $input['conversation_id'] ?? 0 );

				$conversation = $this->fetch_conversation( $context, $conversation_id );

				if ( \is_wp_error( $conversation ) ) {
					return $conversation;
				}

				$add    = \array_map( 'trim', \array_map( Format::string( ... ), Format::array( $input['add'] ?? null ) ) );
				$remove = \array_map( 'mb_strtolower', \array_map( 'trim', \array_map( Format::string( ... ), Format::array( $input['remove'] ?? null ) ) ) );

				if ( AiAttribution::is_tag_enabled() ) {
					$add[] = 'ai';
				}

				$tags = Format::tags( $conversation );

				foreach ( $add as $tag ) {
					if ( '' !== $tag ) {
						$tags[] = $tag;
					}
				}

				$result = [];

				foreach ( $tags as $tag ) {
					$key = \mb_strtolower( $tag );

					if ( \in_array( $key, $remove, true ) || \array_key_exists( $key, $result ) ) {
						continue;
					}

					$result[ $key ] = $tag;
				}

				$result = \array_values( $result );

				$context->client->put( 'conversations/' . $conversation_id . '/tags', [ 'tags' => $result ] );

				AiLog::add(
					'freescout/update-tags',
					$context,
					$ai,
					[ 'conversation_id' => $conversation_id ],
					[
						'old' => Format::tags( $conversation ),
						'new' => $result,
					]
				);

				return [
					'tags' => $result,
				];
			}
		);
	}

	/**
	 * Update custom fields.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function update_custom_fields( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$conversation_id = Format::int( $input['conversation_id'] ?? 0 );

				$conversation = $this->fetch_conversation( $context, $conversation_id );

				if ( \is_wp_error( $conversation ) ) {
					return $conversation;
				}

				$custom_fields = \array_values(
					\array_map(
						static fn( array $field ): array => [
							'id'    => Format::int( $field['id'] ?? 0 ),
							'value' => Format::string( $field['value'] ?? '' ),
						],
						\array_filter( Format::array( $input['custom_fields'] ?? null ), \is_array( ... ) )
					)
				);

				$context->client->put( 'conversations/' . $conversation_id . '/custom_fields', [ 'customFields' => $custom_fields ] );

				AiLog::add( 'freescout/update-custom-fields', $context, $ai, [ 'conversation_id' => $conversation_id ], [ 'customFields' => $custom_fields ] );

				AiAttribution::tag_conversation( $context, $conversation_id, Format::tags( $conversation ) );

				return [
					'updated' => true,
				];
			}
		);
	}

	/**
	 * Create conversation.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function create_conversation( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$mailbox_id  = Format::int( $input['mailbox_id'] ?? 0 );
				$thread_type = Format::string( $input['thread_type'] ?? 'note' );

				if ( ! $context->can_access_mailbox( $mailbox_id ) ) {
					return Context::forbidden( \__( 'You cannot access this mailbox.', 'solvebeam-mcp-server-for-freescout' ) );
				}

				if ( 'message' === $thread_type && true !== ( $input['send'] ?? false ) ) {
					return new WP_Error(
						'solvebeam_freescout_send_required',
						\__( 'A conversation with thread_type message emails the customer. Only pass send true when the user explicitly asked to email the customer, otherwise use thread_type note.', 'solvebeam-mcp-server-for-freescout' ),
						[ 'status' => 400 ]
					);
				}

				if ( \array_key_exists( 'customer_id', $input ) ) {
					$customer = [ 'id' => Format::int( $input['customer_id'] ) ];
				} elseif ( \array_key_exists( 'customer_email', $input ) ) {
					$customer = [ 'email' => Format::string( $input['customer_email'] ) ];
				} else {
					return new WP_Error(
						'solvebeam_freescout_customer_required',
						\__( 'Pass customer_id or customer_email.', 'solvebeam-mcp-server-for-freescout' ),
						[ 'status' => 400 ]
					);
				}

				$text = Format::text_to_html( Format::string( $input['text'] ?? '' ) );

				if ( 'note' === $thread_type ) {
					$text .= AiAttribution::get_note_html( $ai );
				}

				$thread = [
					'type' => $thread_type,
					'text' => $text,
				];

				if ( 'customer' === $thread_type ) {
					$thread['customer'] = $customer;
				} else {
					$thread['user'] = $context->get_user_id();
				}

				$data = [
					'type'      => Format::string( $input['type'] ?? 'email' ),
					'mailboxId' => $mailbox_id,
					'subject'   => Format::string( $input['subject'] ?? '' ),
					'customer'  => $customer,
					'threads'   => [ $thread ],
				];

				if ( \array_key_exists( 'status', $input ) ) {
					$data['status'] = Format::string( $input['status'] );
				}

				if ( \array_key_exists( 'assign_to', $input ) ) {
					$data['assignTo'] = Format::int( $input['assign_to'] );
				}

				$conversation_id = $context->client->post( 'conversations', $data );

				AiLog::add(
					'freescout/create-conversation',
					$context,
					$ai,
					[
						'conversation_id' => $conversation_id,
						'customer_id'     => Format::int( $customer['id'] ?? 0 ),
					],
					\array_merge(
						\array_intersect_key( $data, \array_flip( [ 'type', 'mailboxId', 'status', 'assignTo' ] ) ),
						[ 'threadType' => $thread_type ]
					)
				);

				AiAttribution::tag_conversation( $context, $conversation_id, [] );

				$conversation = $context->client->get( 'conversations/' . $conversation_id, [ 'embed' => 'tags' ] );

				return [
					'conversation' => Format::conversation( $context->client, $conversation ),
				];
			}
		);
	}
}
