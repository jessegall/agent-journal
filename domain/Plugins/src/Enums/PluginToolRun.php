<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a tool of a plugin runs: while the agent waits for its result, or as a check of the project with its own card.
 */
enum PluginToolRun: string
{
    use ComparesSelf;

    case Now = 'now';
    case Process = 'process';
}
