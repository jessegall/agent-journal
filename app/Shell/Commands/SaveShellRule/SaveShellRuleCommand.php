<?php

declare(strict_types=1);

namespace App\Shell\Commands\SaveShellRule;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\ShellCommand;

/**
 * A project owner writes a declaration and approves it in one step; both the proposal and the approval are recorded
 * (story 81). A test, check or build still goes through a request, as its reader must be proven.
 *
 * @extends ShellCommand<ApprovalReceipt>
 */
#[HandledBy(SaveShellRuleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::ConfigureProcesses)]
final readonly class SaveShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $requestId,
        public ProposedRule $proposed,
        public int $expectedActiveRevision,
        public string $reason,
        public ProjectSelection $projects,
    ) {}
}
