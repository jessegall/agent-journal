<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;

/**
 * Whether a docked card is pinned.
 */
final class DockItemPinData extends JournalData
{
    public function __construct(
        public readonly bool $isPinned,
    ) {}
}
