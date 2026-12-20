# SolveBeam MCP Server for FreeScout

Registers a [Model Context Protocol (MCP)](https://modelcontextprotocol.io) server in WordPress that exposes the [FreeScout](https://freescout.net/) help desk as MCP tools, using the WordPress Abilities API and the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter). The abilities call the [FreeScout API](https://api-docs.freescout.net/).

Based on the [SolveBeam WordPress Plugin Boilerplate](https://github.com/solvebeam/solvebeam-wordpress-plugin-boilerplate).

## Why WordPress?

FreeScout has no MCP server or AI abilities of its own. Running the MCP server in WordPress gives:

- Authentication of AI assistants through WordPress, for example OAuth with [SolveBeam OAuth Server](https://github.com/solvebeam/solvebeam-oauth-server), so the FreeScout API key never leaves the server.
- One MCP endpoint per person, acting as their own FreeScout user (see [Access](#access)).
- The abilities are also available to other WordPress code, through the Abilities API and its REST endpoints.

## Requirements

- PHP 8.3+
- WordPress 6.9+ (Abilities API in core)
- FreeScout with the [API & Webhooks module](https://freescout.net/module/api-webhooks/)
- For tags and custom fields: the Tags and Custom Fields modules

## Settings

**Settings → FreeScout MCP Server** (`/wp-admin/options-general.php?page=solvebeam_freescout_mcp_server`): the FreeScout URL and an API key from **Manage → API & Webhooks** in FreeScout. The page shows the connection status of the current user, the MCP server URL and the available tools.

The settings can also be defined in `wp-config.php`, which takes precedence and keeps the API key out of the database:

```php
define( 'SOLVEBEAM_FREESCOUT_URL', 'https://freescout.example.com' );
define( 'SOLVEBEAM_FREESCOUT_API_KEY', '…' );
```

### Cloudflare Access

When FreeScout is behind [Cloudflare Access](https://developers.cloudflare.com/cloudflare-one/policies/access/), the API requests from WordPress need a [service token](https://developers.cloudflare.com/cloudflare-one/identity/service-tokens/):

1. Create a service token in Cloudflare Zero Trust under **Access controls → Service credentials**.
2. Add an Access application for the `/api/` path of FreeScout (for example `freescout.example.com/api/`) with a policy that has the **Service Auth** action and includes the service token.
3. Enter the Client ID and Client Secret under **Cloudflare Access** on the settings page, or define them in `wp-config.php`:

```php
define( 'SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_ID', '….access' );
define( 'SOLVEBEAM_FREESCOUT_CF_ACCESS_CLIENT_SECRET', '…' );
```

The requests then carry the `CF-Access-Client-Id` and `CF-Access-Client-Secret` headers, and FreeScout still checks the API key.

## Access

The FreeScout API key gives access to everything, so the plugin limits what a WordPress user can do:

- The abilities require the `use_freescout_mcp` capability. Users with `manage_options` (administrators) have it; grant it to other roles or users with a role editor.
- The abilities act as the **FreeScout user with the same email address** as the WordPress user. When the email addresses differ, an administrator sets the **FreeScout email address** on the profile of the WordPress user. Other users can't change it, so they can't act as another FreeScout user. Without a matching active FreeScout user, every ability is refused.
- Conversations are limited to the **mailboxes this FreeScout user can access** (`GET /api/mailboxes?userId=…`). Conversations in other mailboxes return 404. Customers are not bound to a mailbox in FreeScout, so all customers are available.
- Notes, replies and changes are made as this FreeScout user (`user` / `byUser`), so FreeScout shows who did what.
- The FreeScout user and mailboxes are cached for 5 minutes per WordPress user.

## MCP server

| | |
|---|---|
| Server ID | `solvebeam-mcp-server-for-freescout` |
| HTTP endpoint | `/wp-json/solvebeam-mcp-server-for-freescout/v1/mcp` |

The server uses [direct tool registration](https://github.com/WordPress/mcp-adapter/blob/trunk/docs/guides/default-server.md#custom-server-direct-tool-registration): every ability is its own MCP tool (`freescout/get-conversation` becomes `freescout-get-conversation`). Use the `solvebeam_freescout_mcp_server_tools` filter to change the list.

### Abilities

| Ability | Description | FreeScout API |
|---|---|---|
| `freescout/get-current-user` | The FreeScout user the tools act as, and its mailboxes. | `GET users?email=` |
| `freescout/list-mailboxes` | Mailboxes the user can access. | `GET mailboxes?userId=` |
| `freescout/list-folders` | Folders of a mailbox with counts. | `GET mailboxes/{id}/folders` |
| `freescout/list-users` | FreeScout users (agents). | `GET users` |
| `freescout/list-tags` | Tags with the number of conversations. | `GET tags` |
| `freescout/list-custom-fields` | Custom fields of a mailbox with dropdown options. | `GET mailboxes/{id}/custom_fields` |
| `freescout/search-conversations` | Search by mailbox, folder, status, assignee, customer, number, subject, tag and date. | `GET conversations` |
| `freescout/get-conversation` | Conversation with all threads as plain text, tags and custom fields. | `GET conversations/{id}` |
| `freescout/create-note` | Internal note. | `POST conversations/{id}/threads` |
| `freescout/create-reply` | Reply to the customer, **as draft** unless `send` is true. | `POST conversations/{id}/threads` |
| `freescout/update-conversation` | Status, assignee, mailbox, priority, subject or customer. | `PUT conversations/{id}` |
| `freescout/update-tags` | Add and remove tags, other tags stay. | `PUT conversations/{id}/tags` |
| `freescout/update-custom-fields` | Custom field values. | `PUT conversations/{id}/custom_fields` |
| `freescout/create-conversation` | New conversation starting with a note, a customer message or an email. | `POST conversations` |
| `freescout/search-customers` | Search by name, email or phone. | `GET customers` |
| `freescout/get-customer` | Customer with emails, phones, address and custom fields. | `GET customers/{id}` |
| `freescout/create-customer` | New customer, refused when an email address already exists. | `POST customers` |
| `freescout/update-customer` | Change customer fields, add email addresses. | `PUT customers/{id}` |

There are no delete abilities.

### AI attribution

Abilities that change something require an `ai` input with the provider and model of the AI assistant, like the Orbis and Lookup MCP servers:

```json
"ai": {
	"provider_id": "anthropic",
	"provider_name": "Anthropic",
	"model_id": "claude-opus-5-5",
	"model_name": "Claude Opus 5.5"
}
```

FreeScout has no meta that can be set through the API, so the attribution is:

| Change | In FreeScout |
|---|---|
| Internal note, conversation starting with a note | A line below the note: *Via Claude Opus 5.5 (Anthropic).* Only agents see notes. |
| Reply to the customer | Nothing, it would end up in the email to the customer. |
| Status, assignee, tags, custom fields, customers | Nothing extra: FreeScout shows the change as made by the FreeScout user. |

With **Add the ai tag to conversations changed through AI** in the settings, every conversation changed through an ability gets the `ai` tag (requires the Tags module). A failure to add the tag does not fail the ability.

#### AI log

Every change is stored in the `{prefix}solvebeam_freescout_ai_log` table: date, ability, WordPress user, FreeScout user, conversation, thread and customer IDs, AI provider and model, and the changes (status, state, tags, names of changed customer fields). The texts of notes and replies are not stored, they stay in FreeScout. The **AI log** tab of the settings page lists the entries with links to FreeScout, and can be filtered by conversation.

Uninstalling the plugin removes the table and the settings.

### Safeguards

- Replies are saved as drafts (`state: draft`) that the user reviews and sends in FreeScout. Only with `send: true` are they sent; the tool description tells the AI assistant to do so only when the user explicitly asks.
- `freescout/create-conversation` with `thread_type: message` emails the customer, so it requires `send: true` as well. The default `thread_type` is `note`.
- Text from the AI assistant is plain text: it is escaped and converted to paragraphs and links, so it cannot inject HTML into emails.
- Thread bodies are returned as plain text, which keeps the output small.
- The MCP `initialize` response contains instructions about drafts, conversation IDs versus numbers and personal data.

### STDIO (WP-CLI)

```sh
wp mcp-adapter serve --user=admin --server=solvebeam-mcp-server-for-freescout
```

### HTTP

This plugin does not handle authentication itself. Use, for example, [SolveBeam OAuth Server](https://github.com/solvebeam/solvebeam-oauth-server) to add OAuth, in which case MCP clients start the authorization flow automatically, or application passwords.

## Development

```sh
composer install
npm install
npx wp-env start
```

```sh
composer run phpcs
composer run phpstan
composer run build
```

Deploy with [Deployer](https://deployer.org/) to the hosts defined for `solvebeam-mcp-server-for-freescout` in `~/deployer.php` (or the file in `DEPLOYER_IMPORT`):

```sh
composer run deploy
```

## License

GPL-2.0-or-later
