<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\CancelRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Support\Command;

/**
 * The author of a proposal takes it back before review; it stays readable as history.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class CancelRuleProposalCommand extends Command
{
    public function __construct(public string $proposalId) {}
}
