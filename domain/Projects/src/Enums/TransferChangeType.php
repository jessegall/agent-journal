<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a transfer does to one file on the side it goes to.
 */
enum TransferChangeType: string
{
    use ComparesSelf;

    case Added = 'added';
    case Changed = 'changed';
    case ChangedOnBothSides = 'changed_on_both_sides';
    case Deleted = 'deleted';
}
