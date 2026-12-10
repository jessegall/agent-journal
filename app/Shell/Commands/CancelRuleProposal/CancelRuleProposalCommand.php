<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelRuleProposal;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Shell\Policies\RuleProposalPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * The author of a proposal takes it back before review; it stays readable as history.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[Authorize(RuleProposalPolicy::class, AccessType::Update, record: 'proposalId')]
final readonly class CancelRuleProposalCommand extends ShellCommand
{
    public function __construct(public string $proposalId) {}
}
