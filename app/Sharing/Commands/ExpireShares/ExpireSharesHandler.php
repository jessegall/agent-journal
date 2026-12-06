<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ExpireShares;

use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareEnding;
use App\Sharing\Support\ShareExpiry;
use App\Support\Resolver\Attributes\Locked;

final readonly class ExpireSharesHandler extends SharingCommandHandler
{
    private const int MOST_PER_RUN = 100;

    /**
     * @param  ShareResolver<Share>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ShareResolver $share,

        // ----------[ Dependencies ]----------

        private ShareEnding $endings,

    ) {}

    public function handle(ExpireSharesCommand $command): ShareExpiry
    {
        $due = array_values($this->share->pastDeadline(self::MOST_PER_RUN + 1)->many()->resolve()->all());
        $batch = array_slice($due, 0, self::MOST_PER_RUN);

        foreach ($batch as $share) {
            $this->endings->expire($share);
        }

        return new ShareExpiry(count($batch), count($due) > self::MOST_PER_RUN);
    }
}
