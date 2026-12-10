<?php

declare(strict_types=1);

namespace App\Shell\Policies;

use App\Access\Contracts\Policy;
use App\Shell\Models\RuleProposal;

/**
 * Who may change a rule proposal, such as revising or cancelling it: only its author.
 */
final readonly class RuleProposalPolicy implements Policy
{
    public static function model(): string
    {
        return RuleProposal::class;
    }
}
