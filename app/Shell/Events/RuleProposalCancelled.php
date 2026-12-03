<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\RuleProposalEvent;

/**
 * A command rule proposal was cancelled by its author.
 */
final readonly class RuleProposalCancelled implements RuleProposalEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $proposalId,
    ) {}
}
