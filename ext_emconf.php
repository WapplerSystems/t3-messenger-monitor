<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Messenger Monitor',
    'description' => 'Backend module to monitor Symfony Messenger queues (queued/failed).',
    'category' => 'be',
    'author' => 'WapplerSystems',
    'author_email' => '',
    'state' => 'beta',
    'version' => '14.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '14.0.0-14.99.99',
            'php' => '8.2.0-8.5.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
