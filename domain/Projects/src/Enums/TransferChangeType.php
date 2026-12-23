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

    /**
     * The change as shown in a transfer.
     */
    public function label(): string
    {
        return match ($this) {
            self::Added => __('projects.transfer_dialog.change.added'),
            self::Changed => __('projects.transfer_dialog.change.changed'),
            self::ChangedOnBothSides => __('projects.transfer_dialog.change.changed_on_both_sides'),
            self::Deleted => __('projects.transfer_dialog.change.deleted'),
        };
    }
}
