<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Http\Navigation\Layout\Data\MenuConfirmationData;
use App\Http\Navigation\Layout\Data\MenuCopyData;
use App\Http\Navigation\Layout\Data\MenuDialogData;
use Spatie\LaravelData\Optional;

/**
 * What one menu item does on the record it was opened on, as its owner decided: open or send a route, open a
 * dialog, or copy; with the reason it cannot be used now, and the question it asks before it acts.
 *
 * @deprecated
 */
final readonly class RecordMenuChoice
{
    public function __construct(
        public NamedMenuRoute|MenuDialogData|MenuCopyData $operation,
        public string|Optional $disabledReason = new Optional(),
        public MenuConfirmationData|Optional $confirmation = new Optional(),
    ) {}
}
