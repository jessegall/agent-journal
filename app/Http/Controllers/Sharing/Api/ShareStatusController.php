<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing\Api;

use App\Http\Sharing\ShareProposalReader;
use App\Sharing\Data\ShareProposals;
use App\Sharing\Dtos\ShareStatusPayload;

/**
 * Answers the current actor's share proposals.
 */
final readonly class ShareStatusController
{
    public function __invoke(ShareStatusPayload $call, ShareProposalReader $proposals): ShareProposals
    {
        return ShareProposals::from(['proposals' => $proposals->ownedProposals()]);
    }
}
