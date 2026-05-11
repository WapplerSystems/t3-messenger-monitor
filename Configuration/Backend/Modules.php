<?php

return [
    'system_messengermonitor' => [
        'parent' => 'system',
        'position' => ['after' => 'extensionmanager'],
        'access' => 'admin',
        'workspaces' => 'live',
        'path' => '/module/system/messenger-monitor',
        'iconIdentifier' => 'actions-envelope-open-text',
        'labels' => 'LLL:EXT:messenger_monitor/Resources/Private/Language/locallang_mod.xlf',
        'aliases' => ['tools_messengermonitor'],
        'routes' => [
            '_default' => [
                'target' => WapplerSystems\MessengerMonitor\Controller\Backend\MessengerMonitorController::class . '::indexAction',
            ],
        ],
    ],
];
