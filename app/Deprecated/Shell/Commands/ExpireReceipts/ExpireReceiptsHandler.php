<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ExpireReceipts;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\ShellReceiptResolver;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;
use App\Deprecated\Shell\Commands\ExpireReceipts\ExpireReceiptsCommand;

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
