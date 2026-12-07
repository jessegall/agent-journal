<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\ShellCommand;

/**
 * A project owner approves a proposal's current revision, with its proven reader when it is a test, check or build.
 *
 * @extends ShellCommand<ApprovalReceipt>
 */
#[HandledBy(ApproveRuleProposalHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class ApproveRuleProposalCommand extends ShellCommand
{
    public function __construct(public string $proposalId, public OwnerApproval $approval) {}
}
