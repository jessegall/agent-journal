<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\SystemLog\Enums\LogSeverity;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colour a state is shown in: done, needing attention, failed, at work, quiet, or waiting to start.
 */
#[TypeScript]
enum StateTone: string
{
    use ComparesSelf;
    case Good = 'good';
    case Warn = 'warn';
    case Danger = 'danger';
    case Busy = 'busy';
    case Quiet = 'quiet';
    case Waiting = 'waiting';

    /**
     * The colour a line of the system log shows in.
     */
    public static function ofSeverity(LogSeverity $severity): self
    {
        return match ($severity) {
            LogSeverity::Notice => self::Quiet,
            LogSeverity::Warning => self::Warn,
            LogSeverity::Error => self::Danger,
        };
    }
}
