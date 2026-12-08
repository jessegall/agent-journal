<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\RuleProposalEvent;

/**
 * A command rule proposal was adopted.
 */
final readonly class RuleProposalAdopted implements RuleProposalEvent, ShellEvent
{
    public function __construct(
        public string $proposalId,
    ) {}
}
