<?php

declare(strict_types=1);

namespace App\Accounts\Data;

final readonly class SelectedAccount
{
    public function __construct(
        public AccountRowData $row,
        public int $usagePage,
        public int $usageLastPage,
    ) {}
}
