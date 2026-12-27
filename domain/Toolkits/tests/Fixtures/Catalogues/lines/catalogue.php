<?php

declare(strict_types=1);

/*
 * A release with a step of Dockerfile lines, a tool on it and a toolkit of that tool.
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
                'recipeDigest' => '0f035c771ee905bdecdde5dcb3540977d50d440123e5a021a6968300bc9fc442',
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
