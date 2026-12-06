<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing\Api;

use App\Http\Sharing\ShareProposalReader;
use App\Sharing\Data\ShareProposalList;

/**
 * Answers the current actor's share proposals.
 */
final readonly class ShareStatusController
{
    public function __invoke(ShareProposalReader $proposals): ShareProposalList
    {
        return ShareProposalList::from(['proposals' => $proposals->ownedProposals()]);
    }
}
