<?php
/**
 * Customers abilities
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
 * Customers abilities class
 *
 * Customers in FreeScout are not bound to a mailbox, every FreeScout user
 * can see and edit them.
 */
final class CustomersAbilities {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );
	}

	/**
	 * Get the JSON schema of the customer fields that can be set.
	 *
	 * @return array<string, mixed>
	 */
	private function get_fields_schema(): array {
		$list = static fn( string $description ): array => [
			'type'        => 'array',
			'description' => $description,
			'items'       => [
				'type'      => 'string',
				'minLength' => 1,
			],
		];

		return [
			'first_name' => [
				'type'      => 'string',
				'maxLength' => 40,
			],
			'last_name'  => [
				'type'      => 'string',
				'maxLength' => 40,
			],
			'company'    => [
				'type'      => 'string',
				'maxLength' => 60,
			],
			'job_title'  => [
				'type'      => 'string',
				'maxLength' => 60,
			],
			'notes'      => [ 'type' => 'string' ],
			'phones'     => $list( \__( 'Phone numbers, replaces the current phone numbers.', 'solvebeam-mcp-server-for-freescout' ) ),
			'websites'   => $list( \__( 'Website URLs, replaces the current websites.', 'solvebeam-mcp-server-for-freescout' ) ),
			'address'    => [
				'type'                 => 'object',
				'properties'           => [
					'address' => [ 'type' => 'string' ],
					'zip'     => [ 'type' => 'string' ],
					'city'    => [ 'type' => 'string' ],
					'state'   => [ 'type' => 'string' ],
					'country' => [
						'type'        => 'string',
						'description' => \__( 'Two-letter ISO country code, for example NL.', 'solvebeam-mcp-server-for-freescout' ),
						'pattern'     => '^[A-Za-z]{2}$',
					],
				],
				'additionalProperties' => false,
			],
		];
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$customer_id_schema = [
			'type'        => 'integer',
			'description' => \__( 'ID of the customer, see freescout/search-customers.', 'solvebeam-mcp-server-for-freescout' ),
			'minimum'     => 1,
		];

		$customer_output_schema = [
			'type'       => 'object',
			'properties' => [
				'customer' => Format::customer_schema(),
			],
		];

		\wp_register_ability(
			'freescout/search-customers',
			[
				'label'               => \__( 'Search customers', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Searches FreeScout customers by name, email address or phone number. Use freescout/search-conversations with customer_id for the conversations of a customer.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => \array_merge(
						[
							'first_name'    => [ 'type' => 'string' ],
							'last_name'     => [ 'type' => 'string' ],
							'email'         => [ 'type' => 'string' ],
							'phone'         => [ 'type' => 'string' ],
							'updated_since' => [
								'type'        => 'string',
								'description' => \__( 'Only customers updated since this date and time (ISO 8601, UTC).', 'solvebeam-mcp-server-for-freescout' ),
								'format'      => 'date-time',
							],
							'sort_field'    => [
								'type'    => 'string',
								'enum'    => [ 'createdAt', 'firstName', 'lastName', 'updatedAt' ],
								'default' => 'createdAt',
							],
							'sort_order'    => [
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
							'customers' => [
								'type'  => 'array',
								'items' => Format::customer_schema(),
							],
						]
					),
				],
				'execute_callback'    => $this->search_customers( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/get-customer',
			[
				'label'               => \__( 'Get customer', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Returns a FreeScout customer with email addresses, phone numbers, address, notes and custom fields.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'customer_id' ],
					'properties'           => [
						'customer_id' => $customer_id_schema,
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $customer_output_schema,
				'execute_callback'    => $this->get_customer( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( true, true ),
			]
		);

		\wp_register_ability(
			'freescout/create-customer',
			[
				'label'               => \__( 'Create customer', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Creates a FreeScout customer. Refuses to create a customer when one of the email addresses already belongs to a customer, use freescout/update-customer for that customer instead.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'emails', 'ai' ],
					'properties'           => \array_merge(
						[
							'emails' => [
								'type'     => 'array',
								'items'    => [
									'type'   => 'string',
									'format' => 'email',
								],
								'minItems' => 1,
							],
							'ai'     => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
						],
						$this->get_fields_schema()
					),
					'additionalProperties' => false,
				],
				'output_schema'       => $customer_output_schema,
				'execute_callback'    => $this->create_customer( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( false, false ),
			]
		);

		\wp_register_ability(
			'freescout/update-customer',
			[
				'label'               => \__( 'Update customer', 'solvebeam-mcp-server-for-freescout' ),
				'description'         => \__( 'Updates a FreeScout customer. Only pass the fields the user asked to change. Use emails_add to add email addresses, the current addresses stay.', 'solvebeam-mcp-server-for-freescout' ),
				'category'            => 'freescout',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'customer_id', 'ai' ],
					'properties'           => \array_merge(
						[
							'customer_id' => $customer_id_schema,
							'emails_add'  => [
								'type'        => 'array',
								'description' => \__( 'Email addresses to add to the customer.', 'solvebeam-mcp-server-for-freescout' ),
								'items'       => [
									'type'   => 'string',
									'format' => 'email',
								],
							],
							'ai'          => AiAttribution::get_schema( \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on.', 'solvebeam-mcp-server-for-freescout' ) ),
						],
						$this->get_fields_schema()
					),
					'additionalProperties' => false,
				],
				'output_schema'       => $customer_output_schema,
				'execute_callback'    => $this->update_customer( ... ),
				'permission_callback' => Plugin::user_can( ... ),
				'meta'                => ConversationsAbilities::meta( false, true ),
			]
		);
	}

	/**
	 * Get the FreeScout API data of the customer fields in the input.
	 *
	 * @param array<mixed> $input Input.
	 * @return array<string, mixed>
	 */
	private function get_data( array $input ): array {
		$data = [];

		$keys = [
			'first_name' => 'firstName',
			'last_name'  => 'lastName',
			'company'    => 'company',
			'job_title'  => 'jobTitle',
			'notes'      => 'notes',
		];

		foreach ( $keys as $key => $api_key ) {
			if ( \array_key_exists( $key, $input ) ) {
				$data[ $api_key ] = Format::string( $input[ $key ] );
			}
		}

		if ( \array_key_exists( 'phones', $input ) ) {
			$data['phones'] = \array_map(
				static fn( mixed $phone ): array => [
					'value' => Format::string( $phone ),
					'type'  => 'work',
				],
				Format::array( $input['phones'] )
			);
		}

		if ( \array_key_exists( 'websites', $input ) ) {
			$data['websites'] = \array_map(
				static fn( mixed $website ): array => [ 'value' => Format::string( $website ) ],
				Format::array( $input['websites'] )
			);
		}

		if ( \array_key_exists( 'address', $input ) ) {
			$address = Format::array( $input['address'] );

			if ( \array_key_exists( 'country', $address ) ) {
				$address['country'] = \strtoupper( Format::string( $address['country'] ) );
			}

			$data['address'] = $address;
		}

		return $data;
	}

	/**
	 * Get a formatted customer.
	 *
	 * @param Context $context     Context.
	 * @param int     $customer_id Customer ID.
	 * @return array{customer: array<string, mixed>}
	 * @throws ApiException Throws an exception when the FreeScout API request fails.
	 */
	private function fetch_customer( Context $context, int $customer_id ): array {
		return [
			'customer' => Format::customer( $context->client, $context->client->get( 'customers/' . $customer_id ) ),
		];
	}

	/**
	 * Search customers.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function search_customers( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			static function ( Context $context ) use ( $input ): array {
				$body = $context->client->get(
					'customers',
					\array_merge(
						[
							'firstName'    => $input['first_name'] ?? null,
							'lastName'     => $input['last_name'] ?? null,
							'email'        => $input['email'] ?? null,
							'phone'        => $input['phone'] ?? null,
							'updatedSince' => $input['updated_since'] ?? null,
							'sortField'    => $input['sort_field'] ?? null,
							'sortOrder'    => $input['sort_order'] ?? null,
						],
						Format::page_query( $input )
					)
				);

				return \array_merge(
					Client::get_page( $body ),
					[
						'customers' => \array_map(
							static fn( array $customer ): array => Format::customer( $context->client, $customer ),
							Client::get_embedded( $body, 'customers' )
						),
					]
				);
			}
		);
	}

	/**
	 * Get customer.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function get_customer( mixed $input ): array|WP_Error {
		$input = Format::array( $input );

		return Context::execute(
			fn( Context $context ): array => $this->fetch_customer( $context, Format::int( $input['customer_id'] ?? 0 ) )
		);
	}

	/**
	 * Create customer.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function create_customer( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$emails = \array_values( \array_map( Format::string( ... ), Format::array( $input['emails'] ?? null ) ) );

				foreach ( $emails as $email ) {
					$existing = Client::get_embedded( $context->client->get( 'customers', [ 'email' => $email ] ), 'customers' );

					if ( [] !== $existing ) {
						return new WP_Error(
							'solvebeam_freescout_customer_exists',
							\sprintf(
								/* translators: 1: email address, 2: customer ID */
								\__( 'The email address %1$s already belongs to customer %2$d.', 'solvebeam-mcp-server-for-freescout' ),
								$email,
								Format::int( $existing[0]['id'] ?? 0 )
							),
							[ 'status' => 409 ]
						);
					}
				}

				$data = $this->get_data( $input );

				$data['emails'] = \array_map(
					static fn( string $email ): array => [
						'value' => $email,
						'type'  => 'work',
					],
					$emails
				);

				$customer_id = $context->client->post( 'customers', $data );

				AiLog::add( 'freescout/create-customer', $context, $ai, [ 'customer_id' => $customer_id ], [ 'fields' => \array_keys( $data ) ] );

				return $this->fetch_customer( $context, $customer_id );
			}
		);
	}

	/**
	 * Update customer.
	 *
	 * @param mixed $input Input.
	 * @return array<mixed>|WP_Error
	 */
	private function update_customer( mixed $input ): array|WP_Error {
		$input = Format::array( $input );
		$ai    = AiAttribution::from_input( $input );

		if ( \is_wp_error( $ai ) ) {
			return $ai;
		}

		return Context::execute(
			function ( Context $context ) use ( $input, $ai ): array|WP_Error {
				$customer_id = Format::int( $input['customer_id'] ?? 0 );

				$data = $this->get_data( $input );

				if ( \is_array( $input['emails_add'] ?? null ) && [] !== $input['emails_add'] ) {
					$data['emails_add'] = \array_values( \array_map( Format::string( ... ), $input['emails_add'] ) );
				}

				if ( [] === $data ) {
					return new WP_Error(
						'solvebeam_freescout_no_changes',
						\__( 'Pass at least one field to change.', 'solvebeam-mcp-server-for-freescout' ),
						[ 'status' => 400 ]
					);
				}

				$context->client->put( 'customers/' . $customer_id, $data );

				AiLog::add( 'freescout/update-customer', $context, $ai, [ 'customer_id' => $customer_id ], [ 'fields' => \array_keys( $data ) ] );

				return $this->fetch_customer( $context, $customer_id );
			}
		);
	}
}
