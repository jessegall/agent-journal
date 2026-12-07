<?php

declare(strict_types=1);

namespace App\Shell\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Shell\Models\RuleProposal;
use Illuminate\Auth\Access\Response;

/**
 * Who may change a rule proposal, such as revising or cancelling it: only its author.
 */
final readonly class RuleProposalPolicy implements Policy
{
    public static function model(): string
    {
        return RuleProposal::class;
    }

    public function edit(Actor $caller, RuleProposal $proposal): Response
    {
        if (! $proposal->isAuthoredBy(ActorReference::of($caller))) {
            return Response::deny('Only the author changes this proposal.');
        }

        return Response::allow();
    }
}
