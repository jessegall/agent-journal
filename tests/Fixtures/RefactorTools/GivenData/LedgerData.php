<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

use App\Engine\Data\JournalData;

final class LedgerData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $status,
    ) {}
}
