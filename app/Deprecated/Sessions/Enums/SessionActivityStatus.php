<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the evidence says an agent's session is doing now; Unknown when the evidence cannot say.
 *
 * @deprecated
 */
#[TypeScript]
enum SessionActivityStatus: string
{
    case Stopped = 'stopped';
    case Starting = 'starting';
    case Working = 'working';
    case Idle = 'idle';
    case Stopping = 'stopping';
    case Interrupting = 'interrupting';
    case Failed = 'failed';
    case Refused = 'refused';
    case WaitingForSignIn = 'waiting-for-sign-in';
    case Unknown = 'unknown';
    case Retired = 'retired';

    /**
     * Whether a start ended without a session: refused, or its account must sign in first.
     */
    public function isStartRefused(): bool
    {
        return in_array($this, [self::Refused, self::WaitingForSignIn], true);
    }

    /**
     * The words the bar shows for this state when nothing more specific names it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Stopped => 'Idle',
            self::Starting => 'Starting',
            self::Working => 'Working',
            self::Idle => 'Idle',
            self::Stopping => 'Stopping',
            self::Interrupting => 'Interrupting',
            self::Failed => 'Failed',
            self::Refused => 'Start refused',
            self::WaitingForSignIn => 'Waiting for sign-in',
            self::Unknown => 'Status unknown',
            self::Retired => 'Retired',
        };
    }
}
