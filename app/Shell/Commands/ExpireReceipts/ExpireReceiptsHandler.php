<?php

declare(strict_types=1);

namespace App\Shell\Commands\ExpireReceipts;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;

/**
 * Expires each receipt of the pass.
 *
 * @deprecated
 */
final readonly class ExpireReceiptsHandler implements CommandHandler
{
    /**
     * @param  ShellReceiptResolver<Collection<int, ShellReceipt>>  $receipts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private ShellReceiptResolver $receipts,

    ) {}

    public function handle(ExpireReceiptsCommand $command): void
    {
        foreach ($this->receipts->dueForExpiry($command->limit)->resolve() as $receipt) {
            $receipt->expire();
        }
    }
}
