<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareProposalStatus;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The calling agent's own share proposals, newest first, as number and state only: never another agent's, never a
 * token, address or configuration.
 */
final readonly class ShareProposalReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareResolver $share,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    /**
     * @return list<ShareProposalStatus>
     */
    public function ownedProposals(): array
    {
        $proposer = $this->actors->actor();

        return array_map(fn (Share $proposal) => $proposal->proposal_status, $this->share->proposedBy($proposer)->resolve());
    }
}
