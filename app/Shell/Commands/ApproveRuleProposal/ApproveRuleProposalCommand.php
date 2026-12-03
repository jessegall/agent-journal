<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Policies\ProcessAdministrationPolicy;
use App\Shell\Resources\ApprovalReceipt;

/**
 * A project owner approves a proposal's current revision, with its proven reader when it is a test, check or build.
 *
 * @extends Command<ApprovalReceipt>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
final readonly class ApproveRuleProposalCommand extends Command
{
    public function __construct(public string $proposalId, public OwnerApproval $approval) {}
}
