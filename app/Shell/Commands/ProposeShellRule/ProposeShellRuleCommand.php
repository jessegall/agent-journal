<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeShellRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\ShellCommand;

/**
 * An agent, or a user, proposes a declaration for the command request it opened: the validated rule with its contract,
 * evidence and examples, under a request id that makes a retry return the same proposal.
 *
 * @extends ShellCommand<ProposalReceipt>
 */
#[HandledBy(ProposeShellRuleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::ChangeShellRequest)]
final readonly class ProposeShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public string $requestId,
        public ProposedRule $proposed,
    ) {}
}
