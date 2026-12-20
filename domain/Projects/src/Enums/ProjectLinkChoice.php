<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the user decides about the folder a machine reported for a project's link.
 */
enum ProjectLinkChoice: string
{
    use ComparesSelf;

    case KeepFiles = 'keep_files';
    case StopAgents = 'stop_agents';
    case Unlink = 'unlink';
}
