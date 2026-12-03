<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Resources\ProposalReceipt;

/**
 * The author of a proposal adds its next revision on top of the revision they read.
 *
 * @extends Command<ProposalReceipt>
 */
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class ReviseRuleProposalCommand extends Command
{
    public function __construct(
        public string $proposalId,
        public int $expectedRevision,
        public ProposedRule $proposed,
    ) {}
}
