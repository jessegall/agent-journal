<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Http\Concerns\NamesPageDataEvents;
use App\Http\Contracts\LivePageData;

enum PageData: string implements LivePageData
{
    use NamesPageDataEvents;

    case InstallationUpdate = 'update';
    case Services = 'services';
    case RequestLog = 'requestLog';
    case ToolCalls = 'toolCalls';
    case SignInReceipts = 'signInReceipt';
    case ScriptTests = 'tests';
    case ProfileScript = 'script';
    case TurnThinking = 'turnThinking';
    case Notifications = 'notificationHead';
}
