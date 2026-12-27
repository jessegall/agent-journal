<?php

declare(strict_types=1);

/*
 * The release with two install steps, with a second tool that offers the command demo from the other step.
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
        'key' => 'extra-files',
        'name' => 'Extra files',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => [
                    'linux/amd64',
                ],
                'source' => 'shipped',
                'recipeDigest' => 'a047255ba2945195ef8e9e8e930430d1671d37776c5c47ad46147fddaba4f820',
                'inputs' => [
                    'exports' => [
                        'extra' => '/opt/programs/extra-files/bin/extra',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'extra',
        'name' => 'Extra',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'extra-files',
                    'version' => 1,
                ],
                'programs' => [
                    'extra' => 'extra',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Demo',
            ],
        ],
    ],
    [
        'key' => 'other-demo',
        'name' => 'Other demo',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'extra-files',
                    'version' => 1,
                ],
                'programs' => [
                    'demo' => 'extra',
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
        'key' => 'both-kit',
        'name' => 'Both-Kit',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'demo',
                        'version' => 1,
                    ],
                    [
                        'key' => 'extra',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
];
