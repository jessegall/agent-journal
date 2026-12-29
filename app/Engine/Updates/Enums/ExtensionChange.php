<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a run of the host updater for an extension does.
 */
enum ExtensionChange: string
{
    use ComparesSelf;
    case Install = 'install';
    case UninstallKeep = 'uninstall-keep';
    case UninstallDelete = 'uninstall-delete';
}
