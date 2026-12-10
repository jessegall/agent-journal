<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\OpenRuleProposal;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectTarget;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\Option;

/**
 * Opens the rule proposal of an author's request id in a project, or finds the one it opened before; only proposing,
 * importing, restoring and saving a shell rule run it.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenRuleProposalCommand extends ShellCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
        public string $requestId,
        public ActorReference $author,
        public ProposedRule $proposed,
        public string|null $shellRequestId = null,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }

    /**
     * The shell request the proposal replies to; none for a proposal made without one.
     *
     * @return Option<string>
     */
    public function repliedShellRequestId(): Option
    {
        return Option::fromValue($this->shellRequestId);
    }
}
