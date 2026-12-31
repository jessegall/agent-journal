<?php

declare(strict_types=1);

namespace Domain\Loans;

use Domain\Shelves\Contracts\ShelfOpening;

final class LedgerOpening implements ShelfOpening
{
    public function open(string $shelfId): void {}
}
