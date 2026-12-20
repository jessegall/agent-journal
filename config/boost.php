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
];
