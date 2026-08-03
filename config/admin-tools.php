<?php

return [
    // Auto-discovery de ferramentas
    'auto_discovery' => [
        'enabled' => env('ADMIN_TOOLS_AUTO_DISCOVERY', true),
        'packages' => env('ADMIN_TOOLS_AUTO_DISCOVER_PACKAGES', true),
    ],

    // Cache de discovery
    'cache' => [
        'enabled' => env('ADMIN_TOOLS_CACHE', false),
        'ttl' => 3600,
    ],

    // Tool Providers a registrar
    'tools' => [
        // Registre aqui seus ToolProviders
    ],
];
