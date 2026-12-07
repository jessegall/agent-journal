<?php

declare(strict_types=1);

namespace App\Shell\Commands\RestoreShellRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ProposalReceipt;
use App\Shell\ShellCommand;

/**
 * A project owner restores an earlier approved revision of a rule: it becomes a new proposal that still needs
 * approval.
 *
 * @extends ShellCommand<ProposalReceipt>
 */
#[HandledBy(RestoreShellRuleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class RestoreShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $classificationRuleId,
        public string $requestId,
        public int $fromRevision,
        public int $expectedRevision,
    ) {}
}
