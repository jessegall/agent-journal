<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a frozen copy is: still being made, or ready to be approved and shared.
 */
enum ReleaseState: string
{
    use ComparesSelf;

    case Preparing = 'preparing';
    case Ready = 'ready';
}
