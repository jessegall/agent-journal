<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Agents\Casts\TrimmedCast;
use App\Processes\Events\ProposalApproved;

/**
 * The model that raises the approval.
 */
final class Proposal
{
    public function approve(string $id): ProposalApproved
    {
        return new ProposalApproved($id);
    }
}
