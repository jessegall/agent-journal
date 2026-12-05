<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RevokeShare;

use App\Access\Contracts\SharePolicy;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareEnding;
use App\Sharing\Support\ShareSummary;

final readonly class RevokeShareHandler extends SharingCommandHandler
{
    public function __construct(
        private SharePolicy $policy,
        private ShareEnding $endings,
    ) {}

    public function handle(RevokeShareCommand $command): ShareSummary
    {
        $owner = $command->dispatchedBy();
        $this->policy->assertEditor($owner);
        $share = Share::ownedForUpdate($command->shareId);
        $this->endings->revoke($share, $owner);

        return $share->summary;
    }
}
