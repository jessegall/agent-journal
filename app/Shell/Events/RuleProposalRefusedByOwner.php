<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Processes\Events\ProcessEvent;
use App\Shell\Contracts\RuleProposalEvent;

/**
 * A rule proposal was refused.
 */
final readonly class RuleProposalRefusedByOwner implements ProcessEvent, RuleProposalEvent
{
    public function __construct(public string $proposalId) {}
}
