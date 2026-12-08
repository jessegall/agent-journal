<?php

declare(strict_types=1);

namespace App\Shell\Commands\AddRuleProposalRevision;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Shell\Dtos\ProposedRule;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * Adds a revision to a rule proposal and makes it current; only opening and revising a proposal run it.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(AddRuleProposalRevisionHandler::class)]
final readonly class AddRuleProposalRevisionCommand extends ShellCommand
{
    public function __construct(
        public string $proposalId,
        public ActorReference $author,
        public ProposedRule $proposed,
    ) {}
}
