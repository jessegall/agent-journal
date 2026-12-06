<?php

declare(strict_types=1);

namespace App\Sharing\Commands\CreateShare;

use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Support\Share\ShareDuration;
use App\Sharing\Support\Share\ShareGrantWriter;
use App\Sharing\Support\ShareSummary;

final readonly class CreateShareHandler extends SharingCommandHandler
{
    public function __construct(
        private ShareGrantWriter $grants,
    ) {}

    public function handle(CreateShareCommand $command): ShareSummary
    {
        $duration = ShareDuration::of($command->minutesUntilExpiry);

        return $this->grants
            ->create($command->dispatchedBy(), $command->previewId, $command->previewDigest, $duration)
            ->summary;
    }
}
