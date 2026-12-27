<?php

declare(strict_types=1);

/*
 * A release whose step of Dockerfile lines names another digest than that of its lines.
 */
return [
    [
        'key' => 'demo-install',
        'name' => 'Demo',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '1111111111111111111111111111111111111111111111111111111111111111',
                'inputs' => [
                    'lines' => 'RUN apt-get install -y demo',
                    'exports' => ['demo' => 'demo'],
                ],
            ],
        ],
    ],
    [
        'key' => 'demo',
        'name' => 'demo',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'demo-install',
                    'version' => 1,
                ],
                'programs' => ['demo' => 'demo'],
                'arguments' => ['--version'],
                'group' => 'Demo',
            ],
        ],
    ],
    [
        'key' => 'demo-kit',
        'name' => 'Demo',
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
                'group' => 'build',
            ],
        ],
    ],
];
