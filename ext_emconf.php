<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Messenger Monitor',
    'description' => 'Backend module to monitor Symfony Messenger queues (queued/failed).',
    'category' => 'be',
    'author' => 'WapplerSystems',
    'author_email' => '',
    'state' => 'beta',
    'version' => '0.1.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-13.9.99',
            'php' => '8.2.0-8.4.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
