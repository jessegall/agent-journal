<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Jobs\CompareAgentPublication;
use App\Engine\Publishing\Jobs\CompareEachPublication;
use App\Engine\Publishing\Listeners\CompareChange;
use App\Engine\Sessions\Events\FileChangesRecorded;
use Domain\Skills\Events\SkillDeleted;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(CompareChange::class)]
final class CompareChangeTest extends EngineTestCase
{
    public function test_ten_changes_of_one_agent_wait_for_one_comparison_of_that_agent(): void
    {
        Queue::fake();

        for ($change = 1; $change <= 10; $change++) {
            $this->changeFilesOf('first-agent');
        }

        Queue::assertPushedOn('images', CompareAgentPublication::class);
        Queue::assertPushedTimes(CompareAgentPublication::class, 1);
        $this->assertSame(1, Queue::delayedSize('images'));
        Queue::assertNotPushed(CompareEachPublication::class);

        $job = Queue::pushed(CompareAgentPublication::class)->sole();

        $this->assertSame('first-agent', $job->actorId);
    }

    public function test_each_agent_that_changed_files_gets_a_comparison_of_its_own(): void
    {
        Queue::fake();

        $this->changeFilesOf('first-agent');
        $this->changeFilesOf('second-agent');

        $compared = Queue::pushed(CompareAgentPublication::class)
            ->map(static fn (CompareAgentPublication $job): string => $job->actorId)
            ->all();

        $this->assertSame(['first-agent', 'second-agent'], $compared);
    }

    public function test_ten_changes_for_every_agent_wait_for_one_comparison_of_each(): void
    {
        Queue::fake();

        for ($change = 1; $change <= 10; $change++) {
            $this->app->make(CompareChange::class)->handle(new SkillDeleted("skill-{$change}", $change));
        }

        Queue::assertPushedOn('images', CompareEachPublication::class);
        Queue::assertPushedTimes(CompareEachPublication::class, 1);
        Queue::assertNotPushed(CompareAgentPublication::class);
    }

    /**
     * The agent changed files of its folder.
     */
    private function changeFilesOf(string $actorId): void
    {
        $changes = new FileChangesRecorded('run', $actorId, 'inbox:chat', $actorId);

        $this->app->make(CompareChange::class)->handle($changes);
    }
}
