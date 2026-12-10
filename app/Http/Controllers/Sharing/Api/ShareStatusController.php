<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing\Api;

use App\Actors\Contracts\CurrentActor;
use App\Http\Resolvers\ProposedSharesResolver;
use App\Sharing\Data\ShareProposalList;

/**
 * Answers the current actor's share proposals.
 *
 * @deprecated
 */
final readonly class ShareStatusController
{
    /**
     * The calling agent's own share proposals, newest first; never another agent's.
     */
    public function __invoke(CurrentActor $actors): ShareProposalList
    {
        $proposals = ProposedSharesResolver::by($actors->actor())->resolve();

        return ShareProposalList::of($proposals);
    }
}
