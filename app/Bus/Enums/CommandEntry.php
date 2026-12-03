<?php

declare(strict_types=1);

namespace App\Bus\Enums;

/**
 * Where a command may be dispatched from: the application's own transports, or one trusted entry of the journal
 * itself. A trusted entry's commands are reachable only through its own dispatcher.
 */
enum CommandEntry: string
{
    case Application = 'application';
    case HostControl = 'host_control';
    case ShareGateway = 'share_gateway';
    case SkillRefresh = 'skill_refresh';
    case EngineCleanup = 'engine_maintenance';
    case AccountMaintenance = 'account_maintenance';
    case DriverWorker = 'driver_worker';
    case FolderReport = 'folder_report';
    case TerminalLink = 'terminal_link';
    case GithubHandover = 'github_handover';
}
