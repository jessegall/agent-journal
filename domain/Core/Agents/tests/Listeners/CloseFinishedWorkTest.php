<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\WorkScope;
use Domain\Core\Agents\Listeners\CloseFinishedWork;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\FinishedWorkCloser;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(CloseFinishedWork::class)]
final class CloseFinishedWorkTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_the_period_ends_with_the_report_after_the_run_and_a_new_question_begins_the_next(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $first = $this->runOf($child, $inboxId);

        $this->dispatch(new EndDriverRunCommand($first->id));

        $this->assertFalse($this->isClosed($first));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'There are ten.'));

        $this->assertTrue($this->isClosed($first));

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'And the API ones?'));

        $second = $this->runOf($child, $inboxId);

        $this->assertNotSame($first->work_scope_id->get(), $second->work_scope_id->get());
        $this->assertFalse($this->isClosed($second));
    }

    public function test_words_written_during_the_run_end_the_period_only_once_the_run_ends(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        $run = $this->runOf($child, $inboxId);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Halfway.'));

        $this->assertFalse($this->isClosed($run));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertTrue($this->isClosed($run));
    }

    public function test_how_far_a_child_is_is_worked_out_only_once_it_reported(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();

        $this->runOf($child, $inboxId);

        $work = AgentAssignment::query()->forInbox($inboxId)->sole();
        $close = fn () => $this->app->make(FinishedWorkCloser::class)->close($work->refresh());

        $this->assertSame([], $this->queriesOn('driver_runs', $close));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'There are ten.'));

        $this->assertNotSame([], $this->queriesOn('driver_runs', $close));
    }

    /**
     * A new run of the child in the inbox.
     */
    private function runOf(AgentResource $child, string $inboxId): DriverRun
    {
        $tokenHash = DriverRun::hashOf(Str::random());
        $command = new CreateDriverRunCommand($child->actorId(), $inboxId, $tokenHash, AppServerDriver::class);

        return DriverRun::query()->findOrFail($this->dispatch($command)->id);
    }

    /**
     * Whether the run's period of work ended.
     */
    private function isClosed(DriverRun $run): bool
    {
        return WorkScope::query()->findOrFail($run->work_scope_id->get())->closed_at->isDefined();
    }
}
