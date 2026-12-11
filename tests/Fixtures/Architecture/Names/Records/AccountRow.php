<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\Names\Records;

final readonly class AccountRow
{
    public function __construct(public string $accountRow, public string $account) {}
}
