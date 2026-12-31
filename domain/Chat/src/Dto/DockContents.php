<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;

/**
 * What the dock of a chat holds: its open items, the cards in view and those behind them.
 */
final readonly class DockContents
{
    /**
     * @param  list<DockItem>  $openItems
     * @param  list<DockItemData>  $shown
     * @param  list<DockItemData>  $overflow
     */
    public function __construct(
        public array $openItems,
        public array $shown,
        public array $overflow,
    ) {}
}
