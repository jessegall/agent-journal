<?php

declare(strict_types=1);

return [
    /*
     * Claude Code reads CLAUDE.md, which only imports AGENTS.md: boost writes every agent's guidelines into AGENTS.md,
     * so they load once.
     */
    'agents' => [
        'claude_code' => [
            'guidelines_path' => 'AGENTS.md',
        ],
    ],
];
