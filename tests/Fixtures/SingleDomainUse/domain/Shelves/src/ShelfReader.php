<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleDomainUse\Shelves;

use Tests\Fixtures\SingleDomainUse\App\LabelPrinter;
use Tests\Fixtures\SingleDomainUse\App\LabelProvider;
use Tests\Fixtures\SingleDomainUse\App\ShelfCounter;
use Tests\Fixtures\SingleDomainUse\App\Storable;
use Tests\Fixtures\SingleDomainUse\App\Weighable;

/**
 * Reads the contracts and texts of the core.
 */
final class ShelfReader
{
    public function __construct(
        public LabelProvider $labels,
        public LabelPrinter $printer,
        public ShelfCounter $counter,
        public Storable $stored,
        public Weighable $weighable,
    ) {}

    public function texts(): array
    {
        return [__('core.shelf.empty'), __('core.dialog.close')];
    }
}
