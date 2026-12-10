<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

/**
 * What the one next step of a refused start leads to, which the browser maps to a field or an action.
 *
 * @deprecated
 */
enum StartRemedyType: string
{
    case ChooseModel = 'choose-model';
    case ChooseDriver = 'choose-driver';
    case ChooseAccount = 'choose-account';
    case ReviewConfiguration = 'review-configuration';
    case RetryStart = 'retry-start';
    case ConnectHost = 'connect-host';
    case StartNewSession = 'start-new-session';
    case ChooseSession = 'choose-session';
    case OperatorInstruction = 'operator-instruction';

    /**
     * The start form's field this step is taken at, which a browser's refusal is shown under; a step no field takes
     * is shown for the whole command.
     */
    public function field(): string
    {
        return match ($this) {
            self::ChooseModel => 'model',
            self::ChooseDriver => 'driver',
            self::ChooseAccount => 'accountId',
            self::ChooseSession, self::StartNewSession => 'sessionId',
            self::ReviewConfiguration, self::RetryStart, self::ConnectHost,
            self::OperatorInstruction => 'command',
        };
    }
}
