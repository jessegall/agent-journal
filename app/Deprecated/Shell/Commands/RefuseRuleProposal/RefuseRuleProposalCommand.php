<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RefuseRuleProposal;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A project owner refuses a proposal with a reason its author is told; the request it answered is refused too.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RefuseRuleProposalCommand extends ShellCommand
{
    public function __construct(public string $proposalId, public string $reason) {}
}
