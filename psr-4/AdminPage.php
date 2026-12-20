<?php
/**
 * Admin page
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

/**
 * Admin page class
 *
 * Adds a "Settings → FreeScout MCP Server" page with the FreeScout URL and
 * API key, the connection status and the MCP server URL.
 */
final class AdminPage {
	/**
	 * Construct.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct(
		/**
		 * Plugin.
		 *
		 * @var Plugin
		 */
		private readonly Plugin $plugin
	) {
		\add_action( 'admin_menu', $this->admin_menu( ... ) );
		\add_action( 'admin_init', $this->register_settings( ... ) );

		\add_filter(
			'plugin_action_links_' . \plugin_basename( \dirname( __DIR__ ) . '/solvebeam-mcp-server-for-freescout.php' ),
			$this->plugin_action_links( ... )
		);
	}

	/**
	 * Get the URL of the page.
	 *
	 * @return string
	 */
	public function get_url(): string {
		return \admin_url( 'options-general.php?page=solvebeam_freescout_mcp_server' );
	}

	/**
	 * Admin menu.
	 *
	 * @return void
	 */
	private function admin_menu(): void {
		\add_options_page(
			\__( 'SolveBeam MCP Server for FreeScout', 'solvebeam-mcp-server-for-freescout' ),
			\__( 'FreeScout MCP Server', 'solvebeam-mcp-server-for-freescout' ),
			'manage_options',
			'solvebeam_freescout_mcp_server',
			$this->render( ... )
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	private function register_settings(): void {
		\register_setting(
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_url',
			[
				'type'              => 'string',
				'sanitize_callback' => static fn( mixed $value ): string => \untrailingslashit( \esc_url_raw( Format::string( $value ) ) ),
				'default'           => '',
			]
		);

		\register_setting(
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_api_key',
			[
				'type'              => 'string',
				'sanitize_callback' => fn( mixed $value ): string => $this->sanitize_secret( 'solvebeam_freescout_api_key', $value ),
				'default'           => '',
			]
		);

		\add_settings_section(
			'solvebeam_freescout_mcp_server_connection',
			\__( 'FreeScout', 'solvebeam-mcp-server-for-freescout' ),
			static function (): void {
				echo '<p>';
				\esc_html_e( 'The FreeScout API requires the API & Webhooks module. Create an API key in FreeScout under Manage → API & Webhooks.', 'solvebeam-mcp-server-for-freescout' );
				echo '</p>';
			},
			'solvebeam_freescout_mcp_server'
		);

		\add_settings_field(
			'solvebeam_freescout_url',
			\__( 'URL', 'solvebeam-mcp-server-for-freescout' ),
			function (): void {
				$this->render_field( 'solvebeam_freescout_url', 'SOLVEBEAM_FREESCOUT_URL', 'url', Settings::get_url() );
			},
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_mcp_server_connection',
			[ 'label_for' => 'solvebeam_freescout_url' ]
		);

		\add_settings_field(
			'solvebeam_freescout_api_key',
			\__( 'API key', 'solvebeam-mcp-server-for-freescout' ),
			function (): void {
				$this->render_field( 'solvebeam_freescout_api_key', 'SOLVEBEAM_FREESCOUT_API_KEY', 'password', '' );
			},
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_mcp_server_connection',
			[ 'label_for' => 'solvebeam_freescout_api_key' ]
		);

		\register_setting(
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_cf_access_client_id',
			[
				'type'              => 'string',
				'sanitize_callback' => static fn( mixed $value ): string => \sanitize_text_field( Format::string( $value ) ),
				'default'           => '',
			]
		);

		\register_setting(
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_cf_access_client_secret',
			[
				'type'              => 'string',
				'sanitize_callback' => fn( mixed $value ): string => $this->sanitize_secret( 'solvebeam_freescout_cf_access_client_secret', $value ),
				'default'           => '',
			]
		);

		\add_settings_section(
			'solvebeam_freescout_mcp_server_cf_access',
			\__( 'Cloudflare Access', 'solvebeam-mcp-server-for-freescout' ),
			static function (): void {
				echo '<p>';
				\esc_html_e( 'Only needed when FreeScout is behind Cloudflare Access. Create a service token in Cloudflare Zero Trust and allow it in an Access application for the /api/ path of FreeScout. The requests to the FreeScout API then carry the headers of the service token.', 'solvebeam-mcp-server-for-freescout' );
				echo '</p>';
			},
			'solvebeam_freescout_mcp_server'
		);

		\add_settings_field(
			'solvebeam_freescout_cf_access_client_id',
			\__( 'Client ID', 'solvebeam-mcp-server-for-freescout' ),
			function (): void {
				$this->render_field( 'solvebeam_freescout_cf_access_client_id', 'SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_ID', 'text', Settings::get_cf_access_client_id() );
			},
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_mcp_server_cf_access',
			[ 'label_for' => 'solvebeam_freescout_cf_access_client_id' ]
		);

		\add_settings_field(
			'solvebeam_freescout_cf_access_client_secret',
			\__( 'Client Secret', 'solvebeam-mcp-server-for-freescout' ),
			function (): void {
				$this->render_field( 'solvebeam_freescout_cf_access_client_secret', 'SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_SECRET', 'password', '' );
			},
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_mcp_server_cf_access',
			[ 'label_for' => 'solvebeam_freescout_cf_access_client_secret' ]
		);

		\register_setting(
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_ai_tag',
			[
				'type'              => 'boolean',
				'sanitize_callback' => static fn( mixed $value ): bool => (bool) $value,
				'default'           => false,
			]
		);

		\add_settings_section(
			'solvebeam_freescout_mcp_server_ai',
			\__( 'AI attribution', 'solvebeam-mcp-server-for-freescout' ),
			static function (): void {
				echo '<p>';
				\esc_html_e( 'Tools that change something require the AI provider and model. They are shown below internal notes and stored in the AI log, never added to replies to customers.', 'solvebeam-mcp-server-for-freescout' );
				echo '</p>';
			},
			'solvebeam_freescout_mcp_server'
		);

		\add_settings_field(
			'solvebeam_freescout_ai_tag',
			\__( 'Tag', 'solvebeam-mcp-server-for-freescout' ),
			static function (): void {
				\printf(
					'<label><input type="checkbox" id="solvebeam_freescout_ai_tag" name="solvebeam_freescout_ai_tag" value="1" %s /> %s</label>',
					\checked( AiAttribution::is_tag_enabled(), true, false ),
					\esc_html__( 'Add the ai tag to conversations changed through AI.', 'solvebeam-mcp-server-for-freescout' )
				);

				echo '<p class="description">';
				\esc_html_e( 'Requires the Tags module in FreeScout. Every agent sees the tag.', 'solvebeam-mcp-server-for-freescout' );
				echo '</p>';
			},
			'solvebeam_freescout_mcp_server',
			'solvebeam_freescout_mcp_server_ai',
			[ 'label_for' => 'solvebeam_freescout_ai_tag' ]
		);
	}

	/**
	 * Sanitize a secret, such as the API key.
	 *
	 * Secrets are not shown in the form, an empty field keeps the current value.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Value.
	 * @return string
	 */
	private function sanitize_secret( string $option, mixed $value ): string {
		$value = \trim( Format::string( $value ) );

		if ( '' === $value ) {
			return Format::string( \get_option( $option, '' ) );
		}

		return \sanitize_text_field( $value );
	}

	/**
	 * Render a settings field.
	 *
	 * @param string $name          Option name.
	 * @param string $constant_name Constant that overrides the option.
	 * @param string $type          Input type.
	 * @param string $value         Value.
	 * @return void
	 */
	private function render_field( string $name, string $constant_name, string $type, string $value ): void {
		$defined = Settings::is_defined( $constant_name );

		\printf(
			'<input type="%s" id="%s" name="%s" value="%s" class="regular-text code" autocomplete="off" %s %s />',
			\esc_attr( $type ),
			\esc_attr( $name ),
			\esc_attr( $name ),
			\esc_attr( $value ),
			\disabled( $defined, true, false ),
			( 'password' === $type && '' !== Format::string( \get_option( $name, '' ) ) ) ? 'placeholder="••••••••"' : ''
		);

		if ( $defined ) {
			echo '<p class="description">';
			\printf(
				/* translators: %s: constant name */
				\esc_html__( 'Defined with the %s constant in wp-config.php.', 'solvebeam-mcp-server-for-freescout' ),
				'<code>' . \esc_html( $constant_name ) . '</code>'
			);
			echo '</p>';
		} elseif ( 'password' === $type ) {
			echo '<p class="description">';
			\esc_html_e( 'Leave empty to keep the current value.', 'solvebeam-mcp-server-for-freescout' );
			echo '</p>';
		}
	}

	/**
	 * Plugin action links.
	 *
	 * @param array<string|int, string> $links Plugin action links.
	 * @return array<string|int, string>
	 */
	private function plugin_action_links( array $links ): array {
		if ( ! \current_user_can( 'manage_options' ) ) {
			return $links;
		}

		return \array_merge(
			[
				'settings' => \sprintf(
					'<a href="%s">%s</a>',
					\esc_url( $this->get_url() ),
					\esc_html__( 'Settings', 'solvebeam-mcp-server-for-freescout' )
				),
			],
			$links
		);
	}

	/**
	 * Render the connection status for the current user.
	 *
	 * @return void
	 */
	private function render_status(): void {
		if ( null === Settings::get_client() ) {
			echo '<p>';
			\esc_html_e( 'Enter the FreeScout URL and API key.', 'solvebeam-mcp-server-for-freescout' );
			echo '</p>';

			return;
		}

		$result = Context::execute(
			static fn( Context $context ): array => [
				'user'        => Format::user( $context->user ),
				'mailbox_ids' => $context->mailbox_ids,
			]
		);

		if ( \is_wp_error( $result ) ) {
			\printf(
				'<div class="notice notice-error inline"><p>%s</p></div>',
				\nl2br( \esc_html( $result->get_error_message() ) )
			);

			return;
		}

		$user = Format::array( $result['user'] ?? null );

		\printf(
			'<div class="notice notice-success inline"><p>%s</p></div>',
			\esc_html(
				\sprintf(
					/* translators: 1: FreeScout user name, 2: email address, 3: number of mailboxes */
					\_n(
						'Connected. You act as FreeScout user %1$s (%2$s) with access to %3$d mailbox.',
						'Connected. You act as FreeScout user %1$s (%2$s) with access to %3$d mailboxes.',
						\count( Format::array( $result['mailbox_ids'] ?? null ) ),
						'solvebeam-mcp-server-for-freescout'
					),
					Format::string( $user['name'] ?? '' ),
					Format::string( $user['email'] ?? '' ),
					\count( Format::array( $result['mailbox_ids'] ?? null ) )
				)
			)
		);
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	private function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab of the page, nothing is changed.
		$tab = \sanitize_key( \wp_unslash( $_GET['tab'] ?? '' ) );

		$tabs = [
			''       => \__( 'Settings', 'solvebeam-mcp-server-for-freescout' ),
			'ai-log' => \__( 'AI log', 'solvebeam-mcp-server-for-freescout' ),
		];

		if ( ! \array_key_exists( $tab, $tabs ) ) {
			$tab = '';
		}

		?>
		<div class="wrap">
			<h1><?php echo \esc_html( \get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo \esc_url( '' === $key ? $this->get_url() : \add_query_arg( 'tab', $key, $this->get_url() ) ); ?>" class="nav-tab <?php echo ( $key === $tab ) ? 'nav-tab-active' : ''; ?>"><?php echo \esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php

			if ( 'ai-log' === $tab ) {
				$this->render_ai_log();
			} else {
				$this->render_settings();
			}

			?>
		</div>
		<?php
	}

	/**
	 * Render the AI log tab.
	 *
	 * @return void
	 */
	private function render_ai_log(): void {
		require_once \ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

		$table = new AiLogListTable();

		$table->prepare_items();

		$conversation_id = $table->get_conversation_id();

		?>
		<p>
			<?php \esc_html_e( 'Changes made in FreeScout through the MCP server, with the AI provider and model. The texts of notes and replies are in FreeScout.', 'solvebeam-mcp-server-for-freescout' ); ?>
		</p>

		<?php if ( $conversation_id > 0 ) : ?>
			<p>
				<?php

				\printf(
					/* translators: %d: conversation ID */
					\esc_html__( 'Showing conversation %d.', 'solvebeam-mcp-server-for-freescout' ),
					\esc_html( (string) $conversation_id )
				);

				?>
				<a href="<?php echo \esc_url( \add_query_arg( 'tab', 'ai-log', $this->get_url() ) ); ?>"><?php \esc_html_e( 'Show all', 'solvebeam-mcp-server-for-freescout' ); ?></a>
			</p>
		<?php endif; ?>

		<?php

		$table->display();
	}

	/**
	 * Render the settings tab.
	 *
	 * @return void
	 */
	private function render_settings(): void {
		$server_url = $this->plugin->get_server_url();

		?>
			<form action="options.php" method="post">
				<?php

				\settings_fields( 'solvebeam_freescout_mcp_server' );

				\do_settings_sections( 'solvebeam_freescout_mcp_server' );

				\submit_button();

				?>
			</form>

			<h2><?php \esc_html_e( 'Status', 'solvebeam-mcp-server-for-freescout' ); ?></h2>

			<?php $this->render_status(); ?>

			<h2><?php \esc_html_e( 'MCP server', 'solvebeam-mcp-server-for-freescout' ); ?></h2>

			<p>
				<?php \esc_html_e( 'Connect an AI assistant, such as Claude, ChatGPT or Cursor, to FreeScout through the Model Context Protocol (MCP). The tools act as the FreeScout user with the same email address as the WordPress user, and only see the mailboxes of that user.', 'solvebeam-mcp-server-for-freescout' ); ?>
			</p>

			<p>
				<input type="text" id="solvebeam-freescout-mcp-server-url" class="large-text code" value="<?php echo \esc_attr( $server_url ); ?>" readonly="readonly" onfocus="this.select();" />
			</p>

			<p>
				<button type="button" class="button" onclick="navigator.clipboard.writeText( document.getElementById( 'solvebeam-freescout-mcp-server-url' ).value );">
					<?php \esc_html_e( 'Copy URL', 'solvebeam-mcp-server-for-freescout' ); ?>
				</button>
			</p>

			<h3><?php \esc_html_e( 'Tools', 'solvebeam-mcp-server-for-freescout' ); ?></h3>

			<table class="widefat striped">
				<tbody>
					<?php foreach ( $this->plugin->get_tool_ability_names() as $name ) : ?>
						<?php $ability = \wp_get_ability( $name ); ?>
						<tr>
							<td><code><?php echo \esc_html( \str_replace( '/', '-', $name ) ); ?></code></td>
							<td><?php echo \esc_html( null === $ability ? '' : $ability->get_description() ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php
	}
}
