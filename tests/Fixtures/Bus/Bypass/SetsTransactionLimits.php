<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Bypass;

use Illuminate\Database\ConnectionInterface;

final class SetsTransactionLimits
{
    public function limit(ConnectionInterface $database): void
    {
        // A sample the transaction rule names: a limit written by hand outside the transaction class.

        $database->statement("SET LOCAL lock_timeout = '10ms'");
    }
}
