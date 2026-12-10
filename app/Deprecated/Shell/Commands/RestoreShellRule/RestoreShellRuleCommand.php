<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RestoreShellRule;

use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\ShellCommand;

/**
 * A project owner restores an earlier approved revision of a rule: it becomes a new proposal that still needs
 * approval.
 *
 * @extends ShellCommand<ProposalReceipt>
 *
 * @deprecated
 */
final readonly class RestoreShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $classificationRuleId,
        public string $requestId,
        public int $fromRevision,
        public int $expectedRevision,
    ) {}
}
