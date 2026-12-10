<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\HookPayload;
use App\Drivers\JsonHooks;

/**
 * Claude's hooks: its shell tool reports what it printed as stdout and stderr.
 */
final readonly class Hooks extends JsonHooks
{
    public const string PROVIDER = 'claude';

    /**
     * The agent image holds the journal's hooks and settings as Claude's managed configuration, so a call reads the
     * project's settings only.
     */
    public const array SETTINGS = [
        '--setting-sources',
        'project',
    ];

    protected function outputOf(HookPayload $hook): string
    {
        return $hook->responseStdout().$hook->responseStderr();
    }
}
