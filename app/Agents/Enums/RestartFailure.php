<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * Why a restart failed when the journal itself names the cause; a refused start fails with that refusal's own words.
 *
 * @deprecated
 */
enum RestartFailure: string
{
    case SessionEnded = 'session-ended';
    case NotWoken = 'not-woken';

    public function sentence(): string
    {
        return match ($this) {
            self::SessionEnded => 'The session ended before the restart was applied.',
            self::NotWoken => 'The agent could not be woken on its new settings.',
        };
    }
}
