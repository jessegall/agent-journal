<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RevokeShare;

use App\Sharing\Commands\Support\EndsShares;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareSummary;

/**
 * @deprecated
 */
final readonly class RevokeShareHandler extends SharingCommandHandler
{
    use EndsShares;

    public function handle(RevokeShareCommand $command): ShareSummary
    {
        $owner = $command->actor();

        $share = Share::ownedForUpdate($command->shareId);

        $this->revokeShare($share, $owner);

        return $share->summary;
    }
}
