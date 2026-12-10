<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing\Api;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Resolvers\ProposedSharesResolver;
use App\Deprecated\Sharing\Data\ShareProposalList;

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
