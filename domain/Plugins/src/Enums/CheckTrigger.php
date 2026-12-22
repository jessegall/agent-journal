<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What started a check run: someone by hand, or an agent's edits to files the check reads, which only advises.
 */
enum CheckTrigger: string
{
    use ComparesSelf;

    case Manual = 'manual';
    case Edits = 'edits';
}
