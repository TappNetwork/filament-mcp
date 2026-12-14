# Changelog

All notable changes to `filament-mcp` will be documented in this file.

## v0.2.2 - 2026-12-14

- Add opt-in team visibility to Connected agents with `canViewAllConnections()`. Authorized viewers see each user's name and email beside their MCP authorizations. Other users still see only their own connections, and disconnect remains owner-only.

## v0.2.1 - 2026-12-13

- Connected agents shows how to connect an agent: three steps, each OAuth server's URL with a copy button, and where to add a connector in Claude, ChatGPT, Cursor and VS Code. Publish the translations to change the client list.

## v0.2.0 - 2026-12-11

- Opt-in OAuth support maps Laravel MCP's `mcp:use` scope to an explicit list of tool abilities. Existing personal tokens and default behavior are unchanged.
- A Connected agents page lets users revoke their own MCP access and refresh tokens for an agent without affecting other users or unrelated tokens.
- `FilamentMcpPlugin::personalAccessTokens(false)` supports OAuth-only panels. The host application supplies Passport routes, consent, and its own login and access policy.

## Earlier changes

- Optional Tapp Portal MCP audit forwarder. Set `PORTAL_MCP_AUDIT_URL` and `PORTAL_MCP_AUDIT_TOKEN` (and optionally `PORTAL_MCP_AUDIT_APP` / `PORTAL_MCP_AUDIT_TIMEOUT`) to queue a minimal tool-call event to Portal. Independent of the local activity log; unset env vars keep current behaviour.

- Group the token form's abilities into sections. Tag a tool with `#[AbilityGroup('LMS')]` and its ability appears under "LMS abilities" with its own select-all, below a select-all for everything. Untagged tools fall under "General" and `abilities.extra` under "Other". One section renders a flat list as before. `McpServer` and `McpServerRegistry` gain `groupedAbilities()`; `abilities()` is unchanged.

- A tool label derived from a class name drops its trailing " Tool" (`ListSitesTool` shows as "List Sites"). Declared titles and labels are kept, and ability keys don't change, so existing tokens keep working. Each group's checkbox list is labelled with its group name for screen readers.

- The install command adds `HasApiTokens` to `final`, `readonly`, and `abstract` user models, including attributes above the class. A newly published Sanctum migration uses `uuidMorphs` or `ulidMorphs` when the user key is a UUID, a ULID, or a string. Install steps require the package from Packagist.

- Opt-in manage-all for MCP tokens via `FilamentMcpPlugin::canManageAllTokens()` so allowed users see every token (with an Owner column) and can edit or revoke them. Creating a token still issues it for the signed-in user. `FilamentMcpPlugin::canAccess()` limits who can open the page, falling back to `authorization.gate` when unset. `IssuesMcpTokens` gains `allTokensQuery()` and `owner()`.

- Edit a token's abilities from the token page. The token keeps its value and gets the new abilities on its next request, with Sanctum and Passport. `IssuesMcpTokens` gains `updateAbilities()` and `allows()`.

- First release: an MCP token page for Filament (token table, expiry, revoking and setup steps for any AI agent), one Sanctum ability per tool, ability groups, tool-call enforcement, an optional audit log and an install command.
