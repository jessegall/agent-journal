<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ReviseRuleProposal;

use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\ShellCommand;

/**
 * The author of a proposal adds its next revision on top of the revision they read.
 *
 * @extends ShellCommand<ProposalReceipt>
 *
 * @deprecated
 */
final readonly class ReviseRuleProposalCommand extends ShellCommand
{
    public function __construct(
        public string $proposalId,
        public ProposedRule $proposed,
        public int $expectedRevision,
    ) {}
}
