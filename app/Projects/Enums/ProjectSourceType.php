<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * Where a project's files come from: the installation's configured source.
 */
enum ProjectSourceType: string
{
    case Installation = 'installation';
}
