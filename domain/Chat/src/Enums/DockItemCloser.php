<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Who closes a docked card: the user from the page, or an agent with its tool.
 */
enum DockItemCloser: string
{
    use ComparesSelf;
    case User = 'user';
    case Agent = 'agent';
}
