<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The outcome reported by the preparation command in a fresh copy.
 */
enum MachinePreparationResult: string
{
    use ComparesSelf;

    case Success = 'success';
    case Failed = 'failed';
}
