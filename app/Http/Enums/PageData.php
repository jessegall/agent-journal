<?php

declare(strict_types=1);

namespace App\Http\Enums;

enum PageData: string
{
    case InstallationUpdate = 'update';
    case Services = 'services';
    case RequestLog = 'requestLog';
    case ToolCalls = 'toolCalls';
    case SignInReceipts = 'signInReceipt';
    case ScriptTests = 'tests';
    case TurnThinking = 'turnThinking';

    public function eventName(): string
    {
        return 'page.data.'.$this->value;
    }

    /**
     * The event of this data about one subject, such as one sign-in start, so only the page following it reads again.
     */
    public function eventNameFor(string $subject): string
    {
        return $this->eventName().'.'.$subject;
    }
}
