<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\RuleProposalEvent;

/**
 * A rule proposal was refused.
 */
final readonly class RuleProposalRefusedByOwner implements RuleProposalEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(public string $proposalId) {}
}
