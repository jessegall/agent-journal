<?php

declare(strict_types=1);

/*
 * A release that ships a key a local entry holds.
 */
return [
    [
        'key' => 'demo-files',
        'name' => 'Demo files',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => [
                    'linux/amd64',
                ],
                'source' => 'shipped',
                'recipeDigest' => 'deec2acb00e8df55749a6d5efedfdf4704062b5345631c1aa73216d20222dad1',
                'inputs' => [
                    'exports' => [
                        'demo' => '/opt/programs/demo-files/bin/demo',
                        'demo-two' => '/opt/programs/demo-files/bin/demo-two',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'demo',
        'name' => 'Demo',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'demo-files',
                    'version' => 1,
                ],
                'programs' => [
                    'demo' => 'demo',
                    'demo-two' => 'demo-two',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Demo',
            ],
        ],
    ],
    [
        'key' => 'demo-kit',
        'name' => 'Demo-Kit',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'demo',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
    [
        'key' => 'mine',
        'name' => 'Mine',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'demo',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
];
