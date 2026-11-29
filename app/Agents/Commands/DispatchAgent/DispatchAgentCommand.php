<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchAgent;

use App\Agents\Contracts\DispatchAnswer;
use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Support\Command;
use App\Values\ProfileKey;

/**
 * A parent agent starts a subagent on the profile, named, to do the work: in the source named, else the parent's own
 * registered source, and in the mode named, else a worktree for a writer and the files directly for a reader. The
 * parent is the agent that asks. The answer is the subagent's receipt, naming where it works, or the request waiting for
 * the owner when the subagent would work in another project.
 *
 * @extends Command<DispatchAnswer>
 */
#[RetainedActorRequestKey(answerDays: 30)]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class DispatchAgentCommand extends Command
{
    public function __construct(
        public string $requestId,
        public ProfileKey $profile,
        public string $name,
        public string $work,
        public ProjectSourceType|null $sourceType = null,
        public string|null $sourceId = null,
        public WorkspaceMode|null $workspaceMode = null,
    ) {}
}
