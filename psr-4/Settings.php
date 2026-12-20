<?php
/**
 * Settings
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

/**
 * Settings class
 *
 * The FreeScout URL, API key and Cloudflare Access service token are stored
 * as options, or defined in `wp-config.php` with the `SOLVEBEAM_FREESCOUT_URL`,
 * `SOLVEBEAM_FREESCOUT_API_KEY`, `SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_ID` and
 * `SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_SECRET` constants, which take precedence.
 */
final class Settings {
	/**
	 * Check if a setting is defined in `wp-config.php`.
	 *
	 * @param string $constant_name Constant name.
	 * @return bool
	 */
	public static function is_defined( string $constant_name ): bool {
		return \defined( $constant_name ) && \is_string( \constant( $constant_name ) );
	}

	/**
	 * Get a setting from a constant or an option.
	 *
	 * @param string $constant_name Constant name.
	 * @param string $option_name   Option name.
	 * @return string
	 */
	private static function get( string $constant_name, string $option_name ): string {
		if ( self::is_defined( $constant_name ) ) {
			return Format::string( \constant( $constant_name ) );
		}

		$value = \get_option( $option_name, '' );

		return \is_string( $value ) ? $value : '';
	}

	/**
	 * Get the FreeScout URL.
	 *
	 * @return string
	 */
	public static function get_url(): string {
		return self::get( 'SOLVEBEAM_FREESCOUT_URL', 'solvebeam_freescout_url' );
	}

	/**
	 * Get the FreeScout API key.
	 *
	 * @return string
	 */
	public static function get_api_key(): string {
		return self::get( 'SOLVEBEAM_FREESCOUT_API_KEY', 'solvebeam_freescout_api_key' );
	}

	/**
	 * Get the Client ID of the Cloudflare Access service token.
	 *
	 * @return string
	 */
	public static function get_cf_access_client_id(): string {
		return self::get( 'SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_ID', 'solvebeam_freescout_cf_access_client_id' );
	}

	/**
	 * Get the Client Secret of the Cloudflare Access service token.
	 *
	 * @return string
	 */
	public static function get_cf_access_client_secret(): string {
		return self::get( 'SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_SECRET', 'solvebeam_freescout_cf_access_client_secret' );
	}

	/**
	 * Get the FreeScout API client, or null when FreeScout is not configured.
	 *
	 * When FreeScout is behind Cloudflare Access, the requests carry the
	 * headers of a service token that the Access application allows.
	 *
	 * @link https://developers.cloudflare.com/cloudflare-one/identity/service-tokens/
	 * @return Client|null
	 */
	public static function get_client(): ?Client {
		$url     = self::get_url();
		$api_key = self::get_api_key();

		if ( '' === $url || '' === $api_key ) {
			return null;
		}

		$headers = [];

		$client_id     = self::get_cf_access_client_id();
		$client_secret = self::get_cf_access_client_secret();

		if ( '' !== $client_id && '' !== $client_secret ) {
			$headers['CF-Access-Client-Id']     = $client_id;
			$headers['CF-Access-Client-Secret'] = $client_secret;
		}

		return new Client( $url, $api_key, $headers );
	}
}
