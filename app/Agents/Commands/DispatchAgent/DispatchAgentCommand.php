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
use Symfony\Component\Uid\Ulid;

/**
 * A parent agent starts a named subagent on a profile to do the work, in the named source or its own, in a worktree for
 * a writer and directly for a reader unless a mode is named; it answers the subagent's receipt, or the request that
 * waits for the owner when the subagent would work in another project.
 *
 * @extends Command<DispatchAnswer>
 */
#[RetainedActorRequestKey(answerDays: 30)]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class DispatchAgentCommand extends Command
{
    public function __construct(
        public string $requestKey,
        public ProfileKey $profile,
        public string $name,
        public string $work,
        public ProjectSourceType|null $sourceType = null,
        public string|null $sourceId = null,
        public WorkspaceMode|null $workspaceMode = null,
    ) {}

    /**
     * The subagent's start id, the same for every call under the request key, so a repeated call finds its first start.
     */
    public function startId(): string
    {
        $digest = substr(hash('sha256', "dispatch_agent|{$this->requestKey}", true), 0, 16);

        return strtolower(Ulid::fromBinary($digest)->toBase32());
    }
}
