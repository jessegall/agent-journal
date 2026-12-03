<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing\Api;

use App\Sharing\Data\ShareProposals;
use App\Sharing\Data\ShareProposalStatusData;
use App\Sharing\Dtos\ShareStatusPayload;
use App\Sharing\Support\ShareProposalReader;

/**
 * Answers the current actor's share proposals.
 */
final readonly class ShareStatusController
{
    public function __invoke(ShareStatusPayload $call, ShareProposalReader $proposals): ShareProposals
    {
        $statuses = array_map(ShareProposalStatusData::fromStatus(...), $proposals->ownProposals());

        return ShareProposals::from(['proposals' => $statuses]);
    }
}
