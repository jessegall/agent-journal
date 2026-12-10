<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent's status lets a viewer do now, which the browser maps to its route or dialog. A message starts or
 * resumes a stopped agent, so no action does; Stop ends the session from the inbox list and Interrupt stops the turn
 * from the composer.
 *
 * @deprecated
 */
#[TypeScript]
enum StatusActionType: string
{
    case Retry = 'retry';
    case Switch = 'switch';
    case RefreshStatus = 'check-status';
    case SignIn = 'sign-in';
    case Dismiss = 'dismiss';
    case CancelStart = 'cancel-start';
    case RecheckSwitch = 'recheck-switch';
    case Stop = 'stop';
    case Interrupt = 'interrupt';
    case RetryProviderSession = 'retry-provider-session';
    case StartNewProviderSession = 'new-provider-session';

    /**
     * The button's words; a retry names the operation it repeats.
     */
    public function label(): string
    {
        return match ($this) {
            self::Retry => 'Retry',
            self::Switch => 'Switch',
            self::RefreshStatus => 'Check status',
            self::SignIn => 'Sign in',
            self::Dismiss => 'Dismiss',
            self::CancelStart => 'Cancel start',
            self::RecheckSwitch => 'Check and switch',
            self::Stop => 'End session',
            self::Interrupt => 'Interrupt',
            self::RetryProviderSession => 'Resume the same session',
            self::StartNewProviderSession => 'Start a new session',
        };
    }
}
