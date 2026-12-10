<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\AddRuleProposalRevision;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Adds a revision to a rule proposal and makes it current; only opening and revising a proposal run it.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class AddRuleProposalRevisionCommand extends ShellCommand
{
    public function __construct(
        public string $proposalId,
        public ActorReference $author,
        public ProposedRule $proposed,
    ) {}
}
