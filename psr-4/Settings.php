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
 * The FreeScout URL and API key are stored as options, or defined in
 * `wp-config.php` with the `SOLVEBEAM_FREESCOUT_URL` and
 * `SOLVEBEAM_FREESCOUT_API_KEY` constants, which take precedence.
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
	 * Get the FreeScout API client, or null when FreeScout is not configured.
	 *
	 * @return Client|null
	 */
	public static function get_client(): ?Client {
		$url     = self::get_url();
		$api_key = self::get_api_key();

		if ( '' === $url || '' === $api_key ) {
			return null;
		}

		return new Client( $url, $api_key );
	}
}
