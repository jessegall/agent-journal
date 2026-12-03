<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Processes\Events\ProcessEvent;
use App\Shell\Contracts\RuleProposalEvent;

/**
 * A rule proposal was approved.
 */
final readonly class RuleProposalApproved implements ProcessEvent, RuleProposalEvent
{
    public function __construct(public string $proposalId) {}
}
