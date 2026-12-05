<?php

declare(strict_types=1);

namespace App\Http\Enums;

enum PageData: string
{
    case InstallationUpdate = 'update';
    case Services = 'services';
    case RequestLog = 'requestLog';
    case ToolCalls = 'toolCallsVersion';
    case SignInReceipts = 'signInReceiptsVersion';
    case ScriptTests = 'tests';

    public function eventName(): string
    {
        return 'page.data.'.$this->value;
    }
}
