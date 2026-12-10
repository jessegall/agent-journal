<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProposeRuleDeclaration;

use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\ShellCommand;

/**
 * An agent proposes a declaration for the command request it opened, sent as the JSON text of a declaration file
 * holding it alone and read before it is proposed; its request id makes a retry return the same proposal.
 *
 * @extends ShellCommand<ProposalReceipt>
 *
 * @deprecated
 */
final readonly class ProposeRuleDeclarationCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public string $declarationFile,
    ) {}
}
