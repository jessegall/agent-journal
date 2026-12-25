<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far an integration is from being used by an automation.
 */
#[TypeScript]
enum ServiceState: string
{
    use ComparesSelf;

    case Connected = 'connected';
    case SignInNeeded = 'sign_in_needed';
    case SigningIn = 'signing_in';
    case Elsewhere = 'elsewhere';
    case NoAnswer = 'no_answer';
    case NotConnected = 'not_connected';
    case Gone = 'gone';

    /**
     * The state as a user reads it.
     */
    public function label(): string
    {
        return __("automation.service_state.{$this->value}");
    }

    /**
     * Whether a run can start with it: one that gave no answer last time may give one now.
     */
    public function permitsWork(): bool
    {
        return $this->isOneOf(self::Connected, self::NoAnswer);
    }
}
