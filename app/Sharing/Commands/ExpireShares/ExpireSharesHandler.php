<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ExpireShares;

use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Support\ShareEnding;
use App\Sharing\Support\ShareExpiry;
use App\Support\Resolver\Attributes\Locked;

final readonly class ExpireSharesHandler extends SharingCommandHandler
{
    private const int MOST_PER_RUN = 100;

    public function __construct(
        private ShareEnding $endings,
        #[Locked]
        private ShareResolver $shareResolver,
    ) {}

    public function handle(ExpireSharesCommand $command): ShareExpiry
    {
        $due = $this->shareResolver->pastDeadline(self::MOST_PER_RUN + 1)->many()->resolve()->values();
        $batch = $due->take(self::MOST_PER_RUN)->all();

        foreach ($batch as $share) {
            $this->endings->expire($share);
        }

        return new ShareExpiry(count($batch), count($due) > self::MOST_PER_RUN);
    }
}
