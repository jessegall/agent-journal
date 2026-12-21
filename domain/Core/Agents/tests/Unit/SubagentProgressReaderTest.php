<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(SubagentProgressReader::class)]
final class SubagentProgressReaderTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_journal_subagent_is_done_once_it_wrote_the_newest_message(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $result = 'nine';
        $waiting = $this->progressOf($child);

        $this->assertSame(SubagentStatus::Waiting, $waiting->status);
        $this->assertTrue($waiting->work->isDefined());
        $this->assertTrue($waiting->result->isEmpty());

        $this->asActor($child, fn (): string => $this->write($inboxId, $result));

        $this->assertSame(SubagentStatus::Finished, $this->progressOf($child)->status);
        $this->assertSame($result, $this->progressOf($child)->result->get());

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Count again.'));

        $this->assertSame(SubagentStatus::Waiting, $this->progressOf($child)->status);
    }

    public function test_a_subagent_does_not_run_while_only_its_parent_works_in_their_inbox(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'nine'));

        $runs = $this->createStub(DriverRunStore::class);

        $runs->method('workingSubjectsOf')->willReturn([InboxSubject::of($inboxId)]);
        $runs->method('workingActorIds')->willReturnOnConsecutiveCalls([$parent->actorId()], [$child->actorId()]);

        $this->app->instance(DriverRunStore::class, $runs);

        $this->assertSame(SubagentStatus::Finished, $this->progressOf($child)->status);
        $this->assertSame(SubagentStatus::Running, $this->progressOf($child)->status);
    }

    public function test_an_agent_that_is_no_subagent_is_left_out(): void
    {
        [$parent] = $this->assignedFamily();

        $agents = $this->domain(AgentsApi::class);

        $this->assertSame([], $agents->subagentProgressOf([$parent->id]));
        $this->assertSame([], $agents->subagentActivityOf($parent->id)->toolCalls);
    }

    /**
     * How far the subagent is.
     */
    private function progressOf(AgentResource $child): SubagentProgress
    {
        return $this->domain(AgentsApi::class)->subagentProgressOf([$child->id])[$child->id];
    }
}
