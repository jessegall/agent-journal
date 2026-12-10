<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonHooks;

/**
 * Claude's hooks: its shell tool reports what it printed as stdout and stderr.
 */
final readonly class Hooks extends JsonHooks
{
    public const string PROVIDER = 'claude';

    protected function outputOf(mixed $response): string
    {
        $stdout = is_array($response) && is_string($response['stdout'] ?? null) ? $response['stdout'] : '';
        $stderr = is_array($response) && is_string($response['stderr'] ?? null) ? $response['stderr'] : '';

        return $stdout.$stderr;
    }
}
