<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a child agent was started: by the journal through agents_dispatch, or by its parent's own driver.
 */
enum AgentStartType: string
{
    use ComparesSelf;

    case Journal = 'journal';
    case Native = 'native';
}
