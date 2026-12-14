<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Navigation
    |--------------------------------------------------------------------------
    |
    | The page is hidden from users the authorization gate refuses, in the
    | sidebar and in the user menu.
    |
    */
    'navigation' => [
        'slug' => 'api-tokens',
        'icon' => 'heroicon-o-key',

        'sidebar_menu' => [
            'enabled' => false,
            'sort' => null,
            'group' => null,
        ],

        'user_menu' => [
            'enabled' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tokens
    |--------------------------------------------------------------------------
    |
    | Which personal-access-token system creates the tokens on the Filament
    | page and which route guards mark an MCP server as managed here.
    |
    | driver: "sanctum" (default) or "passport". An app uses one driver.
    | Sanctum (^4) and Passport (^13) are installed separately; this package
    | requires neither. The user model can use Sanctum's HasApiTokens or
    | Passport's, not both, because the two traits define the same methods.
    |
    | guards: auth guards this package looks for on MCP routes. Null uses the
    | driver default (sanctum => ["sanctum"], passport => ["api"]). Set both,
    | for example ["sanctum", "api"], to manage servers registered on either
    | guard. Token creation still uses "driver".
    |
    */
    'auth' => [
        'driver' => 'sanctum',
        'guards' => null,
    ],

    // Opt in after configuring Passport and Mcp::oauthRoutes() in the host.
    // mcp:use grants only these exact tool abilities, never every future tool.
    'oauth' => [
        'enabled' => false,
        'abilities' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Name a gate to limit who can create tokens. Leave it null to let every
    | panel user manage their own tokens. Prefer FilamentMcpPlugin::canAccess()
    | when configuring a panel; this gate is the fallback when that is unset.
    |
    */
    'authorization' => [
        'enabled' => true,
        'gate' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | Every tool on a Sanctum-guarded MCP server becomes an ability on its
    | own. List abilities that aren't MCP tools under "extra".
    |
    */
    'abilities' => [
        'columns' => 2,
        'allow_expiration' => true,
        'default_expiration_days' => 30,
        'expiration_presets' => [7, 30, 60, 90],
        'extra' => [
            // 'reports:read' => 'Read reports',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit log
    |--------------------------------------------------------------------------
    |
    | When spatie/laravel-activitylog is installed, every tool call made with
    | a token is logged under this log name.
    |
    | Portal forwarding is separate: set PORTAL_MCP_AUDIT_URL and
    | PORTAL_MCP_AUDIT_TOKEN to POST each tool call to Tapp Portal. It does
    | not require the local activity log (or audit.enabled). Leaving those
    | env vars unset keeps current behaviour — no network calls.
    |
    */
    'audit' => [
        'enabled' => true,
        'log_name' => 'mcp',

        'portal' => [
            'url' => env('PORTAL_MCP_AUDIT_URL'),
            'token' => env('PORTAL_MCP_AUDIT_TOKEN'),
            'app' => env('PORTAL_MCP_AUDIT_APP'),
            'timeout' => (int) env('PORTAL_MCP_AUDIT_TIMEOUT', 3),
            // Seconds between job attempts after a failed Portal POST.
            'retry_backoff' => [1, 5, 15],
        ],
    ],

];
