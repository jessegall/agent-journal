<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\ReceiptExpiry;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Expires command receipts past their retention and deletes those past their refusal period, for the owner from the
 * command line. An expired receipt keeps only its key, so the key stays refused until it is deleted.
 */
#[AsCommand(
    name: 'bus:expire-receipts',
    description: 'Expire command receipts past their retention; PruneModels removes those past their tombstone',
)]
final class ExpireReceiptsCommand extends Command
{
    public function handle(ReceiptExpiry $receipts): int
    {
        $expired = $receipts->expirePastRetention(CarbonImmutable::now());

        $this->info("Expired {$expired} command receipts.");

        return self::SUCCESS;
    }
}
