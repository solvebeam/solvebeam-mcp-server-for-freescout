<?php
/**
 * Plugin
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

use WP\MCP\Core\McpAdapter;
use WP\MCP\Core\McpServer;
use WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler;
use WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler;
use WP\MCP\Transport\HttpTransport;
use WP\McpSchema\Common\Protocol\DTO\InitializeResult;

/**
 * Plugin class
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Return instance of this class.
	 *
	 * @return self A single instance of this class.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Construct.
	 */
	private function __construct() {
		\add_action( 'plugins_loaded', $this->plugins_loaded( ... ) );
		\add_action( 'wp_abilities_api_categories_init', $this->register_ability_categories( ... ) );
		\add_action( 'mcp_adapter_init', $this->register_mcp_server( ... ) );

		\add_filter( 'user_has_cap', $this->user_has_cap( ... ), 10, 2 );
		\add_filter( 'mcp_adapter_initialize_response', $this->mcp_initialize_response( ... ), 10, 2 );

		( new ConversationsAbilities() )->setup();
		( new CustomersAbilities() )->setup();
		( new HelpDeskAbilities() )->setup();
		( new AiLog() )->setup();
		( new UserProfile() )->setup();

		if ( \is_admin() ) {
			new AdminPage( $this );
		}
	}

	/**
	 * Plugins loaded.
	 *
	 * The MCP Adapter is bundled through Composer and the Jetpack Autoloader, which
	 * resolves the newest available copy once all plugins are loaded. When the
	 * canonical MCP Adapter plugin is active it has already created the singleton.
	 *
	 * @return void
	 */
	private function plugins_loaded(): void {
		if ( \class_exists( McpAdapter::class ) ) {
			McpAdapter::instance();
		}
	}

	/**
	 * Check if the current user can use the FreeScout abilities.
	 *
	 * Requires the `use_freescout_mcp` capability, which administrators have
	 * by default. Grant it to other roles or users with a role editor. The
	 * abilities also require a FreeScout user with the same email address,
	 * and only give access to the mailboxes of that FreeScout user.
	 *
	 * @return bool
	 */
	public static function user_can(): bool {
		return \current_user_can( 'use_freescout_mcp' );
	}

	/**
	 * Give users who can manage options the `use_freescout_mcp` capability.
	 *
	 * @param array<string, bool> $allcaps All capabilities of the user.
	 * @param string[]            $caps    Required primitive capabilities.
	 * @return array<string, bool>
	 */
	private function user_has_cap( $allcaps, $caps ) {
		if ( \in_array( 'use_freescout_mcp', $caps, true ) && ! empty( $allcaps['manage_options'] ) ) {
			$allcaps['use_freescout_mcp'] = true;
		}

		return $allcaps;
	}

	/**
	 * Register ability categories.
	 *
	 * @return void
	 */
	private function register_ability_categories(): void {
		\wp_register_ability_category(
			'freescout',
			[
				'label'       => \__( 'FreeScout', 'solvebeam-mcp-server-for-freescout' ),
				'description' => \__( 'Abilities for working with conversations and customers in the FreeScout help desk.', 'solvebeam-mcp-server-for-freescout' ),
			]
		);
	}

	/**
	 * Get the HTTP endpoint URL of the MCP server.
	 *
	 * @return string
	 */
	public function get_server_url(): string {
		return \rest_url( 'solvebeam-mcp-server-for-freescout/v1/mcp' );
	}

	/**
	 * Get the names of the abilities exposed as tools by the MCP server.
	 *
	 * @return list<string>
	 */
	public function get_tool_ability_names(): array {
		/**
		 * Filters the abilities exposed as tools by the SolveBeam MCP Server for FreeScout.
		 *
		 * @param string[] $tools Ability names.
		 */
		$tools = \apply_filters(
			'solvebeam_freescout_mcp_server_tools',
			[
				'freescout/get-current-user',
				'freescout/list-mailboxes',
				'freescout/list-folders',
				'freescout/list-users',
				'freescout/list-tags',
				'freescout/list-custom-fields',
				'freescout/search-conversations',
				'freescout/get-conversation',
				'freescout/create-note',
				'freescout/create-reply',
				'freescout/update-conversation',
				'freescout/update-tags',
				'freescout/update-custom-fields',
				'freescout/create-conversation',
				'freescout/search-customers',
				'freescout/get-customer',
				'freescout/create-customer',
				'freescout/update-customer',
			]
		);

		return \array_values( \array_filter( (array) $tools, \is_string( ... ) ) );
	}

	/**
	 * Add instructions for AI assistants to the initialize response of the MCP server.
	 *
	 * The MCP Adapter uses the server description as instructions, which
	 * should stay short because it is also shown to users.
	 *
	 * @param mixed $result Initialize result.
	 * @param mixed $server MCP server.
	 * @return mixed
	 */
	private function mcp_initialize_response( mixed $result, mixed $server ): mixed {
		if ( ! $result instanceof InitializeResult || ! $server instanceof McpServer || 'solvebeam-mcp-server-for-freescout' !== $server->get_server_id() ) {
			return $result;
		}

		$data = $result->toArray();

		$data['instructions'] = \implode(
			"\n\n",
			[
				\__( 'Tools for the FreeScout help desk. They act as the FreeScout user with the email address of the logged-in WordPress user, and only see the mailboxes of that user. Use freescout/get-current-user to find out who that is. Tools that change something require the ai input with the exact AI provider and model you run on.', 'solvebeam-mcp-server-for-freescout' ),
				\__( 'Conversations have an id and a number: the number is what users see in FreeScout (#123), the tools need the id. Search by number with freescout/search-conversations. Read a conversation with freescout/get-conversation before replying or changing it, and share its url with the user.', 'solvebeam-mcp-server-for-freescout' ),
				\__( 'Replies to customers are saved as drafts that the user reviews and sends in FreeScout. Only send a reply or email a customer when the user explicitly asks for it, sending cannot be undone. Internal notes are never visible to customers.', 'solvebeam-mcp-server-for-freescout' ),
				\__( 'Conversations contain personal data of customers. Only use it for the task the user asked for.', 'solvebeam-mcp-server-for-freescout' ),
			]
		);

		return InitializeResult::fromArray( $data );
	}

	/**
	 * Register the MCP server.
	 *
	 * Abilities listed here are exposed directly as MCP tools, without the
	 * discover/execute indirection of the default MCP Adapter server.
	 *
	 * @link https://github.com/WordPress/mcp-adapter/blob/trunk/docs/guides/default-server.md#custom-server-direct-tool-registration
	 * @param McpAdapter $adapter The MCP Adapter instance.
	 * @return void
	 */
	private function register_mcp_server( McpAdapter $adapter ): void {
		$adapter->create_server(
			server_id: 'solvebeam-mcp-server-for-freescout',
			server_route_namespace: 'solvebeam-mcp-server-for-freescout/v1',
			server_route: 'mcp',
			server_name: \__( 'SolveBeam MCP Server for FreeScout', 'solvebeam-mcp-server-for-freescout' ),
			server_description: \__( 'MCP server with tools for the FreeScout help desk.', 'solvebeam-mcp-server-for-freescout' ),
			server_version: '1.0.0',
			mcp_transports: [ HttpTransport::class ],
			error_handler: ErrorLogMcpErrorHandler::class,
			observability_handler: NullMcpObservabilityHandler::class,
			tools: $this->get_tool_ability_names(),
			transport_permission_callback: self::user_can( ... )
		);
	}
}
