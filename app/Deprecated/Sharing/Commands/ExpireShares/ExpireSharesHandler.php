<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ExpireShares;

use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Commands\Support\EndsShares;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\ShareExpiry;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Database\Eloquent\Collection;
use App\Deprecated\Sharing\Commands\ExpireShares\ExpireSharesCommand;

/**
 * Ends a batch of the shares past their deadline, and answers how many it ended and whether more wait.
 *
 * @deprecated
 */
final readonly class ExpireSharesHandler extends SharingCommandHandler
{
    use EndsShares;

    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private ShareResolver $shares,

    ) {}

    public function handle(ExpireSharesCommand $command): ShareExpiry
    {
        $due = $this->shares->expiryBatch()->resolve()->values();
        $batch = $due->take(Share::EXPIRY_BATCH);

        foreach ($batch as $share) {
            $this->expireShare($share);
        }

        return new ShareExpiry(count($batch), count($due) > Share::EXPIRY_BATCH);
    }
}
