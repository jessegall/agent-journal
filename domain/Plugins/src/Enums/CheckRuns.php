<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * When a project's plugin checks run: only when someone starts one, or also after an agent's edits to files they read.
 */
enum CheckRuns: string
{
    use ComparesSelf;

    case Manual = 'manual';
    case AfterEdits = 'after_edits';
}
