<?php
/**
 * AI attribution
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
 * AI attribution class
 *
 * Abilities that change something in FreeScout require the AI provider and
 * model in the `ai` input, like the Orbis and Lookup MCP servers. FreeScout
 * has no meta that can be set through the API, so the attribution is:
 *
 * - shown below internal notes, which only agents see;
 * - not added to replies, because it would end up in the email to the customer;
 * - optionally added as the `ai` tag to the conversation;
 * - always stored in the AI log in WordPress, see `AiLog`.
 */
final class AiAttribution {
	/**
	 * Get the JSON schema of the `ai` input.
	 *
	 * @param string $description Description of the `ai` input.
	 * @return array<string, mixed>
	 */
	public static function get_schema( string $description ): array {
		return [
			'type'                 => 'object',
			'description'          => $description,
			'required'             => [ 'provider_id', 'model_id' ],
			'properties'           => [
				'provider_id'   => [
					'type'        => 'string',
					'description' => \__( 'ID of the AI provider, for example "anthropic", "openai" or "google".', 'solvebeam-mcp-server-for-freescout' ),
					'minLength'   => 1,
				],
				'provider_name' => [
					'type'        => 'string',
					'description' => \__( 'Name of the AI provider, for example "Anthropic", "OpenAI" or "Google".', 'solvebeam-mcp-server-for-freescout' ),
				],
				'model_id'      => [
					'type'        => 'string',
					'description' => \__( 'ID of the AI model, for example "claude-opus-4-1", "gpt-5" or "gemini-2.5-pro".', 'solvebeam-mcp-server-for-freescout' ),
					'minLength'   => 1,
				],
				'model_name'    => [
					'type'        => 'string',
					'description' => \__( 'Name of the AI model, for example "Claude Opus 4.1", "GPT-5" or "Gemini 2.5 Pro".', 'solvebeam-mcp-server-for-freescout' ),
				],
			],
			'additionalProperties' => false,
		];
	}

	/**
	 * Get the AI provider and model from the `ai` input.
	 *
	 * @param array<mixed> $input Input.
	 * @return array{provider_id: string, provider_name: string, model_id: string, model_name: string}|WP_Error
	 */
	public static function from_input( array $input ): array|WP_Error {
		$ai = Format::array( $input['ai'] ?? null );

		$value = static fn( string $key ): string => \sanitize_text_field( Format::string( $ai[ $key ] ?? '' ) );

		$attribution = [
			'provider_id'   => $value( 'provider_id' ),
			'provider_name' => $value( 'provider_name' ),
			'model_id'      => $value( 'model_id' ),
			'model_name'    => $value( 'model_name' ),
		];

		if ( '' === $attribution['provider_id'] || '' === $attribution['model_id'] ) {
			return new WP_Error(
				'solvebeam_freescout_missing_ai',
				\__( 'The AI provider and model are required: pass the provider_id and model_id of the exact AI provider and model you run on in the ai input.', 'solvebeam-mcp-server-for-freescout' ),
				[ 'status' => 400 ]
			);
		}

		return $attribution;
	}

	/**
	 * Get the HTML that shows the AI provider and model, for below an internal note.
	 *
	 * @param array{provider_id: string, provider_name: string, model_id: string, model_name: string} $ai AI provider and model.
	 * @return string
	 */
	public static function get_note_html( array $ai ): string {
		$provider = ( '' === $ai['provider_name'] ) ? $ai['provider_id'] : $ai['provider_name'];
		$model    = ( '' === $ai['model_name'] ) ? $ai['model_id'] : $ai['model_name'];

		$text = \sprintf(
			/* translators: 1: AI model, 2: AI provider. */
			\__( 'Via %1$s (%2$s).', 'solvebeam-mcp-server-for-freescout' ),
			'<span title="' . \esc_attr( $ai['model_id'] ) . '">' . \esc_html( $model ) . '</span>',
			\esc_html( $provider )
		);

		return '<p><small>' . $text . '</small></p>';
	}

	/**
	 * Check if conversations changed through an ability get the `ai` tag.
	 *
	 * @return bool
	 */
	public static function is_tag_enabled(): bool {
		return (bool) \get_option( 'solvebeam_freescout_ai_tag', false );
	}

	/**
	 * Add the `ai` tag to a conversation, when enabled.
	 *
	 * The FreeScout API replaces all tags, so the current tags are passed.
	 * A failure, for example when the Tags module is not active, does not
	 * fail the ability: the change itself was made.
	 *
	 * @param Context  $context         Context.
	 * @param int      $conversation_id Conversation ID.
	 * @param string[] $tags            Current tag names of the conversation.
	 * @return void
	 */
	public static function tag_conversation( Context $context, int $conversation_id, array $tags ): void {
		if ( ! self::is_tag_enabled() ) {
			return;
		}

		foreach ( $tags as $tag ) {
			if ( 'ai' === \mb_strtolower( $tag ) ) {
				return;
			}
		}

		$tags[] = 'ai';

		try {
			$context->client->put( 'conversations/' . $conversation_id . '/tags', [ 'tags' => $tags ] );
		} catch ( ApiException ) {
			return;
		}
	}
}
