<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the update bar of the settings stands: the update works, is done or failed.
 */
enum UpdateBarStatus: string
{
    use ComparesSelf;
    case Working = 'working';
    case Done = 'done';
    case Failed = 'failed';
}
