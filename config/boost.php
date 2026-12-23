<?php

declare(strict_types=1);

return [
    /*
     * Boost is a development tool that takes logs from anyone, so it is off unless a developer turns it on.
     */
    'enabled' => (bool) env('BOOST_ENABLED', false),

    /*
     * Claude Code reads CLAUDE.md, which only imports AGENTS.md: boost writes every agent's guidelines into AGENTS.md,
     * so they load once.
     */
    'agents' => ['claude_code' => ['guidelines_path' => 'AGENTS.md']],

    /*
     * The journal has one guideline, "Developing the Journal". What Boost would add says the same again or says it
     * differently, so only the parts on Octane and Wayfinder stay.
     */
    'guidelines' => [
        'exclude' => [
            'foundation',
            'boost',
            'php',
            'deployments',
            'tests',
            'laravel/core',
            'pint/core',
            'phpunit/core',
            'inertia-laravel/core',
            'inertia-vue/core',
        ],
    ],
];
