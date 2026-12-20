<?php
/**
 * SolveBeam MCP Server for FreeScout
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 *
 * @wordpress-plugin
 * Plugin Name:       SolveBeam MCP Server for FreeScout
 * Plugin URI:        https://www.solvebeam.com/
 * Description:       Model Context Protocol (MCP) server that exposes FreeScout help desk abilities as MCP tools, through the WordPress Abilities API and MCP Adapter.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Author:            SolveBeam
 * Author URI:        https://www.solvebeam.com/
 * Text Domain:       solvebeam-mcp-server-for-freescout
 * Domain Path:       /languages/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * GitHub URI:        https://github.com/solvebeam/solvebeam-mcp-server-for-freescout
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	$autoload_path = __DIR__ . '/vendor/autoload_packages.php';

	if ( \file_exists( $autoload_path ) ) {
		require_once $autoload_path;
	}

	Plugin::instance();
} )();
