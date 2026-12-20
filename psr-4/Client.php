<?php
/**
 * FreeScout API client
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

/**
 * FreeScout API client
 *
 * Requires the "API & Webhooks" module in FreeScout.
 *
 * @link https://api-docs.freescout.net/
 */
final class Client {
	/**
	 * Construct.
	 *
	 * @param string                $url     FreeScout URL, for example `https://freescout.example.com`.
	 * @param string                $api_key API key from "Manage → API & Webhooks".
	 * @param array<string, string> $headers Extra request headers, such as those of a Cloudflare Access service token.
	 */
	public function __construct(
		private readonly string $url,
		private readonly string $api_key,
		private readonly array $headers = []
	) {
	}

	/**
	 * Get a web URL in FreeScout.
	 *
	 * @param string $path Path, for example `conversation/123`.
	 * @return string
	 */
	public function get_web_url( string $path ): string {
		return \untrailingslashit( $this->url ) . '/' . \ltrim( $path, '/' );
	}

	/**
	 * GET request.
	 *
	 * @param string               $path  Path relative to `/api/`, for example `conversations`.
	 * @param array<string, mixed> $query Query parameters, empty values are left out.
	 * @return array<mixed>
	 * @throws ApiException Throws an exception when the request fails.
	 */
	public function get( string $path, array $query = [] ): array {
		$query = \array_filter(
			$query,
			static fn( $value ): bool => null !== $value && '' !== $value && [] !== $value
		);

		if ( [] !== $query ) {
			$path .= '?' . \http_build_query( $query, '', '&', \PHP_QUERY_RFC3986 );
		}

		$response = $this->request( 'GET', $path );

		return \is_array( $response['body'] ) ? $response['body'] : [];
	}

	/**
	 * POST request that creates a resource.
	 *
	 * @param string               $path Path relative to `/api/`.
	 * @param array<string, mixed> $data Request data.
	 * @return int ID of the created resource.
	 * @throws ApiException Throws an exception when the request fails or the response has no resource ID.
	 */
	public function post( string $path, array $data ): int {
		$response = $this->request( 'POST', $path, $data );

		if ( $response['resource_id'] <= 0 ) {
			throw new ApiException( 'FreeScout API response has no Resource-ID header.', 502 );
		}

		return $response['resource_id'];
	}

	/**
	 * PUT request.
	 *
	 * @param string               $path Path relative to `/api/`.
	 * @param array<string, mixed> $data Request data.
	 * @return void
	 * @throws ApiException Throws an exception when the request fails.
	 */
	public function put( string $path, array $data ): void {
		$this->request( 'PUT', $path, $data );
	}

	/**
	 * Get the embedded items of a collection response.
	 *
	 * @param array<mixed> $body Response body.
	 * @param string       $key  Key in `_embedded`, for example `conversations`.
	 * @return list<array<mixed>>
	 */
	public static function get_embedded( array $body, string $key ): array {
		$embedded = \is_array( $body['_embedded'] ?? null ) ? $body['_embedded'] : [];

		$items = $embedded[ $key ] ?? [];

		if ( ! \is_array( $items ) ) {
			return [];
		}

		return \array_values( \array_filter( $items, \is_array( ... ) ) );
	}

	/**
	 * Get the page object of a collection response.
	 *
	 * @param array<mixed> $body Response body.
	 * @return array{page: int, per_page: int, total: int, total_pages: int}
	 */
	public static function get_page( array $body ): array {
		$page = \is_array( $body['page'] ?? null ) ? $body['page'] : [];

		return [
			'page'        => Format::int( $page['number'] ?? 1 ),
			'per_page'    => Format::int( $page['size'] ?? 0 ),
			'total'       => Format::int( $page['totalElements'] ?? 0 ),
			'total_pages' => Format::int( $page['totalPages'] ?? 0 ),
		];
	}

	/**
	 * Request.
	 *
	 * @param string                    $method Request method.
	 * @param string                    $path   Path relative to `/api/`.
	 * @param array<string, mixed>|null $data   Request data.
	 * @return array{status: int, resource_id: int, body: mixed}
	 * @throws ApiException Throws an exception when the request fails or the response status is not 2xx.
	 */
	private function request( string $method, string $path, ?array $data = null ): array {
		$url = \untrailingslashit( $this->url ) . '/api/' . $path;

		$args = [
			'method'  => $method,
			// phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout.timeout_timeout -- Creating a conversation in FreeScout can take a while.
			'timeout' => 30,
			'headers' => \array_merge(
				$this->headers,
				[
					'X-FreeScout-API-Key' => $this->api_key,
					'Accept'              => 'application/json',
				]
			),
		];

		if ( null !== $data ) {
			$args['headers']['Content-Type'] = 'application/json; charset=UTF-8';

			$args['body'] = (string) \wp_json_encode( $data );
		}

		$response = \wp_remote_request( $url, $args );

		if ( \is_wp_error( $response ) ) {
			throw new ApiException( \esc_html( $response->get_error_message() ), 502 );
		}

		$status = (int) \wp_remote_retrieve_response_code( $response );
		$body   = \json_decode( \wp_remote_retrieve_body( $response ), true );

		if ( $status < 200 || $status >= 300 ) {
			throw new ApiException( \esc_html( $this->get_error_message( $status, $body ) ), (int) $status );
		}

		/**
		 * FreeScout returns the ID of a created resource in the `Resource-ID` header.
		 *
		 * @link https://api-docs.freescout.net/#create-conversation
		 */
		$resource_id = \wp_remote_retrieve_header( $response, 'resource-id' );

		if ( \is_array( $resource_id ) ) {
			$resource_id = \reset( $resource_id );
		}

		return [
			'status'      => $status,
			'resource_id' => Format::int( $resource_id ),
			'body'        => $body,
		];
	}

	/**
	 * Get error message from a FreeScout error response.
	 *
	 * @link https://api-docs.freescout.net/#errors
	 * @param int   $status Response status.
	 * @param mixed $body   Decoded response body.
	 * @return string
	 */
	private function get_error_message( int $status, mixed $body ): string {
		$message = \sprintf( 'FreeScout API response status %d', $status );

		if ( ! \is_array( $body ) ) {
			return $message;
		}

		if ( \array_key_exists( 'message', $body ) && \is_string( $body['message'] ) ) {
			$message .= ': ' . $body['message'];
		}

		$embedded = \is_array( $body['_embedded'] ?? null ) ? $body['_embedded'] : [];

		$errors = $embedded['errors'] ?? [];

		if ( \is_array( $errors ) ) {
			foreach ( $errors as $error ) {
				if ( ! \is_array( $error ) ) {
					continue;
				}

				$message .= \sprintf(
					"\n- %s: %s",
					\is_string( $error['path'] ?? null ) ? $error['path'] : '',
					\is_string( $error['message'] ?? null ) ? $error['message'] : ''
				);
			}
		}

		return $message;
	}
}
