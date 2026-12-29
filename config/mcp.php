<?php

return [
    'redirect_domains' => [
        'https://chatgpt.com',
    ],

    'admin_emails' => array_values(array_filter(array_map(
        'strtolower',
        array_map('trim', explode(',', (string) env('MCP_ADMIN_EMAILS', ''))),
    ))),

    'admin_seed_password' => env('MCP_ADMIN_PASSWORD'),
];
