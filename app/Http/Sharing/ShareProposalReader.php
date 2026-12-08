<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Resolvers\Sharing\ProposedSharesResolver;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareProposalStatus;

/**
 * The calling agent's own share proposals, newest first, as number and state only: never another agent's, never a
 * token, address or configuration.
 */
final readonly class ShareProposalReader
{
    public function __construct(private CurrentActor $actors) {}

    /**
     * @return list<ShareProposalStatus>
     */
    public function ownedProposals(): array
    {
        $proposer = $this->actors->actor();

        $proposals = ProposedSharesResolver::by($proposer)->resolve();

        return array_values($proposals->map(static fn (Share $proposal) => $proposal->proposal_status)->all());
    }
}
