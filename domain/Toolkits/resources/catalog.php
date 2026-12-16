<?php

declare(strict_types=1);

/*
 * The kits, tools and install steps this release of the journal ships, each listed after the entries it names. A pin
 * names the entry of this release; the import maps it to the revision the catalogue holds. An install step's recipe
 * digest names its reviewed folder under resources/steps/<key>.
 */
return [
    [
        'key' => 'search-tools',
        'name' => 'Search tools',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => [
                    'linux/amd64',
                    'linux/arm64',
                ],
                'source' => 'shipped',
                'recipeDigest' => '53fb4e48eff9a2cd6c597f85a1ff78c85b286e5c347b46204d897d7deb91b073',
                'inputs' => [
                    'exports' => [
                        'rg' => '/opt/programs/search-tools/bin/rg',
                        'fd' => '/opt/programs/search-tools/bin/fd',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'rg',
        'name' => 'ripgrep',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'search-tools',
                    'version' => 1,
                ],
                'programs' => [
                    'rg',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Search',
            ],
        ],
    ],
    [
        'key' => 'fd',
        'name' => 'fd',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'search-tools',
                    'version' => 1,
                ],
                'programs' => [
                    'fd',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Search',
            ],
        ],
    ],
    [
        'key' => 'search',
        'name' => 'Search',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'rg',
                        'version' => 1,
                    ],
                    [
                        'key' => 'fd',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
    [
        'key' => 'python-runtime',
        'name' => 'Python runtime',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => [
                    'linux/amd64',
                    'linux/arm64',
                ],
                'source' => 'shipped',
                'recipeDigest' => 'b9c514b8a5fea56f53da0416cda427653c13a2920817c717c5fb1e1cf2a6259a',
                'inputs' => [
                    'exports' => [
                        'python' => '/opt/programs/python-runtime/bin/python3',
                        'python3' => '/opt/programs/python-runtime/bin/python3',
                        'pip' => '/opt/programs/python-runtime/launchers/pip',
                        'pip3' => '/opt/programs/python-runtime/launchers/pip3',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'python',
        'name' => 'Python',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'python-runtime',
                    'version' => 1,
                ],
                'programs' => [
                    'python',
                    'python3',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Python',
            ],
        ],
    ],
    [
        'key' => 'pip',
        'name' => 'pip',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'python-runtime',
                    'version' => 1,
                ],
                'programs' => [
                    'pip',
                    'pip3',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Python',
            ],
        ],
    ],
    [
        'key' => 'python-toolkit',
        'name' => 'Python',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'python',
                        'version' => 1,
                    ],
                    [
                        'key' => 'pip',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
];
