<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonHooks;

/**
 * Codex's hooks: its shell tool reports what it printed as one text.
 */
final readonly class Hooks extends JsonHooks
{
    public const string PROVIDER = 'codex';

    protected function outputOf(mixed $response): string
    {
        if (is_string($response)) {
            return $response;
        }

        return '';
    }
}
