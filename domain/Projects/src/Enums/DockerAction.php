<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the owner does with a project's own Docker: let its agents use it, or turn it off.
 */
enum DockerAction: string
{
    use ComparesSelf;

    case Enable = 'enable';
    case Disable = 'disable';
}
