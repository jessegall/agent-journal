<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\CleanUpIfAbandoned;
use Domain\Projects\Listeners\CleanUpWorktreesOfGoneAgent;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CleanUpWorktreesOfGoneAgent::class)]
final class CleanUpWorktreesOfGoneAgentTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_dismissed_agent_keeps_its_worktree_for_half_an_hour(): void
    {
        $this->actor();

        [$agent] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        Bus::fake([CleanUpIfAbandoned::class]);

        $this->dismiss($agent->actorId);

        Bus::assertDispatched(
            CleanUpIfAbandoned::class,
            static fn (CleanUpIfAbandoned $job): bool => $job->actorIds === [$agent->actorId] && $job->delay !== null,
        );
    }

    public function test_an_agent_without_a_worktree_queues_nothing(): void
    {
        $this->actor();

        $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::SeparateCopy);

        Bus::fake([CleanUpIfAbandoned::class]);

        $this->dismiss('01aaaaaaaaaaaaaaaaaaaaaaaa');

        Bus::assertNotDispatched(CleanUpIfAbandoned::class);
    }

    private function dismiss(string $actorId): void
    {
        $listener = $this->app->make(CleanUpWorktreesOfGoneAgent::class);

        $listener->handle(new AgentDismissed('01aaaaaaaaaaaaaaaaaaaaaaaa', $actorId, 1, 'Ada'));
    }
}
