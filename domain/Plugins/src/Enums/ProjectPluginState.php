<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a plugin works for a project: every project starts off and needs its own approval.
 */
enum ProjectPluginState: string
{
    use ComparesSelf;
    case Off = 'off';
    case On = 'on';
}
