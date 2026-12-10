<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveRuleProposal;

use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\ShellCommand;

/**
 * A project owner approves a proposal's current revision, with its proven reader when it is a test, check or build.
 *
 * @extends ShellCommand<ApprovalReceipt>
 *
 * @deprecated
 */
final readonly class ApproveRuleProposalCommand extends ShellCommand
{
    public function __construct(public string $proposalId, public OwnerApproval $approval) {}
}
