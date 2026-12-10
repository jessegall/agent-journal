<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\SaveShellRule;

use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\ShellCommand;

/**
 * A project owner writes a declaration and approves it in one step; both the proposal and the approval are recorded
 * (story 81). A test, check or build still goes through a request, as its reader must be proven.
 *
 * @extends ShellCommand<ApprovalReceipt>
 *
 * @deprecated
 */
final readonly class SaveShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $requestId,
        public ProposedRule $proposed,
        public int $expectedActiveRevision,
        public string $reason,
        public string $projectSelectionKey,
    ) {}
}
