<?php

declare(strict_types=1);

namespace App\Shell\Commands\RefuseRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * A project owner refuses a proposal with a reason its author is told; the request it answered is refused too.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(RefuseRuleProposalHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class RefuseRuleProposalCommand extends ShellCommand
{
    public function __construct(public string $proposalId, public string $reason) {}
}
