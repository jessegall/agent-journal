<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Projects\Jobs\CleanUpIfAbandoned;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Cleans up the worktrees of an agent that is deleted, or some time after it is dismissed, as it can still come back.
 */
final readonly class CleanUpWorktreesOfGoneAgent
{
    /**
     * How long, in minutes, a dismissed agent keeps its worktree.
     */
    private const int DISMISSED_MINUTES = 30;

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Queues the check when the agent has a worktree.
     */
    public function handle(AgentDeleted|AgentDismissed $gone): void
    {
        if (! ProjectCheckout::query()->forActor($gone->actorId)->agentWorktrees()->notEnded()->exists()) {
            return;
        }

        $job = new CleanUpIfAbandoned([$gone->actorId]);

        if ($gone instanceof AgentDismissed) {
            $job->delay(now()->addMinutes(self::DISMISSED_MINUTES));
        }

        $this->jobs->dispatch($job);
    }
}
