<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\RefuseRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\CommandRules\Policies\ProcessAdministrationPolicy;
use App\Support\Command;

/**
 * A project owner refuses a proposal with a reason its author is told; the request it answered is refused too.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
final readonly class RefuseRuleProposalCommand extends Command
{
    public function __construct(public string $proposalId, public string $reason) {}
}
