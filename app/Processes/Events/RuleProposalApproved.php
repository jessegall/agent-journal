<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\RuleProposalEvent;

/**
 * A rule proposal was approved.
 */
final readonly class RuleProposalApproved implements ProcessEvent, RuleProposalEvent
{
    public function __construct(public string $proposalId) {}
}
