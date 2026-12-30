<?php

declare(strict_types=1);

namespace App\Engine\States\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a rule about tools says when it applies: the tool may run, it may not, the turn ends, a text goes along, its
 * shell line, its paths or the files it changes decide.
 */
enum ToolRuleType: string
{
    use ComparesSelf;

    case Allow = 'allow';

    case Deny = 'deny';

    case Stop = 'stop';

    case Text = 'text';

    case ShellLine = 'shell_line';

    case StaysInFolder = 'stays_in_folder';

    case OnlyReads = 'only_reads';

    case FolderPending = 'folder_pending';

    case RefusedCommands = 'refused_commands';

    case AllowedCommands = 'allowed_commands';
}
