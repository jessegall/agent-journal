<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RevokeShare;

use App\Deprecated\Sharing\Commands\Support\EndsShares;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Sharing\Commands\RevokeShare\RevokeShareCommand;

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
