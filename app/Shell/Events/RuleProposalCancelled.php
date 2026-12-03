<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Processes\Events\ProcessEvent;
use App\Shell\Contracts\RuleProposalEvent;

/**
 * A command rule proposal was cancelled by its author.
 */
final readonly class RuleProposalCancelled implements ProcessEvent, RuleProposalEvent
{
    public function __construct(
        public string $proposalId,
    ) {}
}
