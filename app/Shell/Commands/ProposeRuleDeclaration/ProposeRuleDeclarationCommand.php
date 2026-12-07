<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeRuleDeclaration;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ProposalReceipt;
use App\Shell\ShellCommand;

/**
 * An agent proposes a declaration for the command request it opened, sent as the JSON text of a declaration file
 * holding it alone and read before it is proposed; its request id makes a retry return the same proposal.
 *
 * @extends ShellCommand<ProposalReceipt>
 */
#[HandledBy(ProposeRuleDeclarationHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Create)]
final readonly class ProposeRuleDeclarationCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public string $declarationFile,
    ) {}
}
