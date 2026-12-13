<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Chat\Models\DockItem;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The version of a docked card the page showed when a button on it was pressed.
 */
final class DockItemVersionData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The version the docked item has now.
     */
    public static function fromDockItem(DockItem $item): self
    {
        return new self($item->version);
    }
}
