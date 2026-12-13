<?php

return [
    'title' => 'Connected agents',
    'description' => 'These agents have permission to use MCP on your behalf. Each row is an authorization. Disconnecting an agent revokes all of its MCP access and refresh tokens for your account. It can ask you to connect again.',
    'agent' => 'Agent',
    'connected' => 'Authorized at',
    'expires' => 'Access token expires',
    'empty' => 'No connected agents',
    'revoke' => 'Disconnect agent',
    'revoke_description' => 'Disconnect every MCP authorization for this agent on your account, including refresh tokens. Other users and personal API tokens are unaffected.',
    'connect_heading' => 'Connect an agent',
    'connect_step_1' => 'In your AI tool, add a custom connector or remote MCP server.',
    'connect_step_2' => 'Paste the server URL below.',
    'connect_step_3' => 'Sign in when the tool asks, and approve access.',
    'server_url' => ':name URL',
    'copy_url' => 'Copy URL',
    'url_copied' => 'URL copied',
    'url_copy_failed' => "Couldn't copy the URL. Select it and copy it yourself.",
    'clients' => [
        'Claude and Claude Desktop' => 'Settings, Connectors, Add custom connector.',
        'ChatGPT' => 'Settings, Apps and Connectors, Create. Developer mode may need to be on.',
        'Cursor' => 'Settings, MCP, Add new MCP server.',
        'VS Code' => 'Run "MCP: Add Server" from the command palette and choose HTTP.',
    ],
];
