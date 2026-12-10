<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Policies\RuleProposalPolicy;
use App\Shell\ShellCommand;

/**
 * The author of a proposal adds its next revision on top of the revision they read.
 *
 * @extends ShellCommand<ProposalReceipt>
 */
#[HandledBy(ReviseRuleProposalHandler::class)]
#[Authorize(RuleProposalPolicy::class, AccessType::Edit, record: 'proposalId')]
final readonly class ReviseRuleProposalCommand extends ShellCommand
{
    public function __construct(
        public string $proposalId,
        public ProposedRule $proposed,
        public int $expectedRevision,
    ) {}
}
