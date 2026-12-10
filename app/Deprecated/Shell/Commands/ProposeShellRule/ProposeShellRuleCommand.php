<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProposeShellRule;

use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\ShellCommand;

/**
 * An agent, or a user, proposes a declaration for the command request it opened: the validated rule with its contract,
 * evidence and examples, under a request id that makes a retry return the same proposal.
 *
 * @extends ShellCommand<ProposalReceipt>
 *
 * @deprecated
 */
final readonly class ProposeShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public string $requestId,
        public ProposedRule $proposed,
    ) {}
}
