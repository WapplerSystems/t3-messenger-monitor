<?php

use WapplerSystems\MessengerMonitor\Controller\Backend\MessengerMonitorController;

return [
    'messenger_monitor_index' => [
        'path' => '/messenger-monitor',
        'target' => MessengerMonitorController::class . '::indexAction',
    ],
];
