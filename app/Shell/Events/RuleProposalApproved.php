<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\RuleProposalEvent;

/**
 * A rule proposal was approved.
 */
final readonly class RuleProposalApproved implements RuleProposalEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(public string $proposalId) {}
}
