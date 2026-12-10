<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Enums;

use App\Deprecated\Http\Concerns\NamesPageDataEvents;
use App\Deprecated\Http\Contracts\LivePageData;

/**
 * @deprecated
 */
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
    case AgentsList = 'agents';
    case TasksList = 'tasks';
    case Problems = 'problems';
    case SetupRun = 'setupRun';
    case Projects = 'projects';
    case ExportAttempt = 'exportAttempt';
    case Accounts = 'accounts';
    case Integrations = 'integrations';
    case Skills = 'skills';
    case Profiles = 'profiles';
    case Templates = 'templates';
    case Plans = 'plans';
    case Documents = 'documents';
    case Reports = 'reports';
    case Comments = 'comments';
    case Shares = 'shares';
    case Rules = 'rules';
    case Reminders = 'reminders';
    case Sequences = 'sequences';
    case SequenceRuns = 'sequenceRuns';
    case Settings = 'settings';
    case ChatMembers = 'chatMembers';
    case ChatUnread = 'chatUnread';
    case ChatCommand = 'chatCommand';

    /**
     * The lists whose membership the shell's navigation and its counts show.
     */
    public const array LISTS = [
        self::AgentsList,
        self::TasksList,
        self::Problems,
        self::SetupRun,
        self::Projects,
        self::Accounts,
        self::Integrations,
        self::Skills,
        self::Profiles,
        self::Templates,
        self::Plans,
        self::Documents,
        self::Reports,
        self::Comments,
        self::Shares,
        self::Rules,
        self::Reminders,
        self::Sequences,
        self::SequenceRuns,
    ];
}
