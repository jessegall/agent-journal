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
                    'rg' => 'rg',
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
                    'fd' => 'fd',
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
                'recipeDigest' => 'f2a86740881b8dbbcff9f1a91f81447e6b8a0e29d9f8ddc984c80fc2a40a1ecf',
                'inputs' => [
                    'exports' => [
                        'python' => '/opt/programs/python-runtime/python/bin/python3',
                        'python3' => '/opt/programs/python-runtime/python/bin/python3',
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
                    'python' => 'python',
                    'python3' => 'python3',
                ],
                'arguments' => [
                    '-c',
                    'import ssl, pip, sys; print(sys.version)',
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
                    'pip' => 'pip',
                    'pip3' => 'pip3',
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
    [
        'key' => 'agent-base',
        'name' => 'Agent image',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => [
                    'linux/amd64',
                    'linux/arm64',
                ],
                'source' => 'base',
                'recipeDigest' => 'e249174db5ec31046d066db164eec9ee8686f2711320d219c4df5048233281bb',
                'inputs' => [
                    'exports' => [
                        'curl' => '/usr/bin/curl',
                        'docker' => '/usr/bin/docker',
                        'git' => '/usr/bin/git',
                        'jq' => '/usr/bin/jq',
                        'make' => '/usr/bin/make',
                        'node' => '/usr/local/bin/node',
                        'npm' => '/usr/local/bin/npm',
                        'npx' => '/usr/local/bin/npx',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'curl',
        'name' => 'curl',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => [
                    'curl' => 'curl',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Web',
            ],
        ],
    ],
    [
        'key' => 'git',
        'name' => 'git',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => [
                    'git' => 'git',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Web',
            ],
        ],
    ],
    [
        'key' => 'jq',
        'name' => 'jq',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => [
                    'jq' => 'jq',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'Web',
            ],
        ],
    ],
    [
        'key' => 'node',
        'name' => 'node',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => [
                    'node' => 'node',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'JavaScript',
            ],
        ],
    ],
    [
        'key' => 'npm',
        'name' => 'npm',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => [
                    'npm' => 'npm',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'JavaScript',
            ],
        ],
    ],
    [
        'key' => 'npx',
        'name' => 'npx',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => [
                    'npx' => 'npx',
                ],
                'arguments' => [
                    '--version',
                ],
                'group' => 'JavaScript',
            ],
        ],
    ],
    [
        'key' => 'web-basics',
        'name' => 'Web basics',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'curl',
                        'version' => 1,
                    ],
                    [
                        'key' => 'jq',
                        'version' => 1,
                    ],
                    [
                        'key' => 'git',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
    [
        'key' => 'javascript',
        'name' => 'JavaScript',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'node',
                        'version' => 1,
                    ],
                    [
                        'key' => 'npm',
                        'version' => 1,
                    ],
                    [
                        'key' => 'npx',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
            ],
        ],
    ],
    [
        'key' => 'web-development',
        'name' => 'Web development',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [],
                'includes' => [
                    [
                        'key' => 'web-basics',
                        'version' => 1,
                    ],
                    [
                        'key' => 'javascript',
                        'version' => 1,
                    ],
                ],
            ],
        ],
    ],
];
