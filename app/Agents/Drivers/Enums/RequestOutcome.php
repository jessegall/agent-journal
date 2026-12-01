<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a driver request ended the way it did, beside its progress.
 */
#[TypeScript]
enum RequestOutcome: string
{
    case NoWork = 'no_work';
    case AlreadyIdle = 'already_idle';
    case TerminalRequired = 'terminal_required';
    case EntryUnavailable = 'entry_unavailable';
    case StopUnconfirmed = 'stop_unconfirmed';
    case ScriptFailed = 'script_failed';
    case Unconfirmed = 'unconfirmed';
    case Refused = 'refused';
    case TurnFailed = 'turn_failed';
    case SignInRefused = 'sign_in_refused';
    case Stopped = 'stopped';

    /**
     * Why the request ended, in words for its agent's conversation, where the outcome says more than that it failed.
     */
    public function explanation(): string|null
    {
        return match ($this) {
            self::SignInRefused => 'Its account\'s sign-in was refused: sign in again on Accounts.',
            default => null,
        };
    }
}
