<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\RuleProposalEvent;

/**
 * A command rule proposal was cancelled by its author.
 */
final readonly class RuleProposalCancelled implements ProcessEvent, RuleProposalEvent
{
    public function __construct(
        public string $proposalId,
    ) {}
}
