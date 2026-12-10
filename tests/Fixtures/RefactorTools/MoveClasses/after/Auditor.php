<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

final class Auditor
{
    public function check(Account $ledger): int
    {
        return $ledger->total() + new Account()->total();
    }
}
