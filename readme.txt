=== SolveBeam MCP Server for FreeScout ===
Contributors: solvebeam
Tags: freescout, mcp, ai, help desk, abilities
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Model Context Protocol (MCP) server that exposes FreeScout help desk abilities as MCP tools, through the WordPress Abilities API and MCP Adapter.

== Description ==

Connect AI assistants such as Claude, ChatGPT or Cursor to your FreeScout help desk through WordPress. Search and read conversations, add internal notes, draft replies, change status, assignee and tags, and manage customers.

The tools act as the FreeScout user with the same email address as the WordPress user, and only see the mailboxes of that user. Replies are saved as drafts unless the user explicitly asks to send them.

Requires the API & Webhooks module in FreeScout.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the "Plugins" menu in WordPress
3. Go to Settings » FreeScout MCP Server and enter the FreeScout URL and API key

== Changelog ==

= 1.0.0 =
* Initial release.
