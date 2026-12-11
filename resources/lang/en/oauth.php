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
];
