<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ExpireShares;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareEnding;
use App\Sharing\Support\ShareExpiry;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Share::class, new PredicateScope('expiryBatch'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::ShareGateway, 'sharing supervisor')]

/**
 * Ends a batch of the shares past their deadline, and answers how many it ended and whether more wait.
 */
final readonly class ExpireSharesHandler extends SharingCommandHandler
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private ShareResolver $shares,

        // ----------[ Dependencies ]----------

        private ShareEnding $endings,

    ) {}

    public function handle(ExpireSharesCommand $command): ShareExpiry
    {
        $due = $this->shares->resolve()->values();
        $batch = $due->take(Share::EXPIRY_BATCH);

        foreach ($batch as $share) {
            $this->endings->expire($share);
        }

        return new ShareExpiry(count($batch), count($due) > Share::EXPIRY_BATCH);
    }
}
