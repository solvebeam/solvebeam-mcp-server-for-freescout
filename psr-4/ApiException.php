<?php
/**
 * FreeScout API exception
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
 * FreeScout API exception class
 *
 * The code is the HTTP status of the FreeScout API response, or 502 when
 * FreeScout could not be reached.
 */
final class ApiException extends \Exception {
	/**
	 * Convert to a WordPress error for ability output.
	 *
	 * @return WP_Error
	 */
	public function to_wp_error(): WP_Error {
		$status = (int) $this->getCode();

		return new WP_Error(
			'solvebeam_freescout_api_error',
			$this->getMessage(),
			[
				'status' => ( $status >= 400 && $status < 600 ) ? $status : 502,
			]
		);
	}
}
