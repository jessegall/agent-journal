<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Whether the card is pinned, with the version of the card the page showed.
 */
final class UpdateDockItemData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
        public readonly DockItemPinData $state,
    ) {}
}
