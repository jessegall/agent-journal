<?php

declare(strict_types=1);

/*
 * A release whose step folder does not hold the files of its digest.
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
                'recipeDigest' => '0000000000000000000000000000000000000000000000000000000000000000',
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
];
