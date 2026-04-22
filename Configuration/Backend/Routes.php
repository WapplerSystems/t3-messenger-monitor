<?php

use WapplerSystems\MessengerMonitor\Controller\Backend\MessengerMonitorController;

return [
    'messenger_monitor_ajax' => [
        'path' => '/messenger-monitor/ajax',
        'target' => MessengerMonitorController::class . '::ajaxAction',
    ],
];
