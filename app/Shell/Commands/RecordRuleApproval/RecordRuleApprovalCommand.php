<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordRuleApproval;

use App\Bus\Attributes\HandledBy;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\ShellCommand;

/**
 * Records an approval of a proposal's current revision and makes it the rule in force. Only the approval of a
 * proposal by its owner and the approval of a proven reader run it.
 *
 * @extends ShellCommand<ApprovalReceipt>
 */
#[HandledBy(RecordRuleApprovalHandler::class)]
final readonly class RecordRuleApprovalCommand extends ShellCommand
{
    public function __construct(public string $proposalId, public OwnerApproval $approval) {}
}
