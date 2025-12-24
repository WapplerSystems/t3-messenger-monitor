<?php

return [
    'tools_messengermonitor' => [
        'parent' => 'tools',
        'position' => ['after' => 'tools_ExtensionmanagerExtensionmanager'],
        'access' => 'admin',
        'workspaces' => 'live',
        'path' => '/module/tools/messenger-monitor',
        'iconIdentifier' => 'actions-system-extension-update', // placeholder
        'labels' => 'LLL:EXT:messenger_monitor/Resources/Private/Language/locallang_mod.xlf',
        'routes' => [
            '_default' => [
                'target' => WapplerSystems\MessengerMonitor\Controller\Backend\MessengerMonitorController::class . '::indexAction',
            ],
        ],
    ],
];
