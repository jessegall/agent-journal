<?php

declare(strict_types=1);

/*
 * The first release of a small catalogue: one step, one tool and two kits.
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
        'key' => 'old-kit',
        'name' => 'Old-Kit',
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
