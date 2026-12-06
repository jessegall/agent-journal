<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Fixtures;

use App\Agents\Models\AgentFocus;
use App\Resolvers\Agents\AgentFocusResolver;
use App\Support\Data\RecordIdentity;
use PhpOption\Option;
use Domain\Tasks\Resolvers\TaskRunResolver;
use App\Actors\Contracts\Actor;
use Closure;
use Domain\Tasks\Commands\AddTaskWait\AddTaskWaitCommand;
use Domain\Tasks\Commands\SkipTaskWait\SkipTaskWaitCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Support\TaskHolderService;
use Domain\Tasks\Models\TaskStartWait;
use PHPUnit\Framework\Assert;
use Tests\Support\Seeding\FixtureAliasRegistry;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjectFactory;

/**
 * Tasks, their runs and their waits, kept under the names a test gives them: a task is made open, a run is started by
 * the named agent through the Tasks command, and a wait is added or skipped as the owner adds or skips one.
 */
final class TaskFixtureBuilder
{
    private const string BRIEF = 'What the task sets out to do.';

    private readonly FixtureAliasRegistry $aliases;

    public function __construct(private readonly TestJournal $journal)
    {
        $this->aliases = new FixtureAliasRegistry('TaskFixtures');
    }

    /** @return Option<RecordIdentity> */
    public function focusOf(string $agent): Option
    {
        $actor = $this->journal->actorCalled($agent);
        $focus = AgentFocusResolver::forAgent($actor->id)->optional()->resolve();

        return $focus->map(static fn (AgentFocus $held) => $held->record);
    }

    /**
     * An open task, made by the owner unless another creator is given, of the creator's project when it is an agent and
     * the local project otherwise.
     */
    public function task(string $name, string $brief = self::BRIEF, Actor|null $creator = null): self
    {
        $this->aliases->claim($name);
        $builder = $creator ?? $this->journal->ownerUser();
        $task = Task::create($name, $brief, $builder, TestProjectFactory::ownerOf($builder));
        $this->aliases->remember($name, $task);

        return $this;
    }

    /**
     * The open task the naming verb makes, given back at once instead of read back by its name.
     */
    public function createTask(string $name, string $brief = self::BRIEF, Actor|null $creator = null): Task
    {
        return $this->task($name, $brief, $creator)->taskCalled($name);
    }

    /**
     * A task the owner made that already stands in this state, with no run behind it, for reads of every state.
     */
    public function taskIn(string $name, TaskStatus $status): self
    {
        $this->aliases->claim($name);
        $owner = $this->journal->ownerUser();

        $task = Task::factory()->create([
            'title' => $name,
            'status' => $status,
            'creator_type' => $owner->actorType(),
            'creator_id' => $owner->actorId(),
        ]);

        $this->aliases->remember($name, $task);

        return $this;
    }

    /**
     * A task its owner finished with this outcome, without a run.
     */
    public function finishedTask(string $name, string $outcome = 'Done.'): self
    {
        $this->task($name)->taskCalled($name)->finish($outcome);

        return $this;
    }

    /**
     * A task its owner cancelled for this reason.
     */
    public function cancelledTask(string $name, string $reason = 'Not needed.'): self
    {
        $this->task($name)->taskCalled($name)->cancel($reason);

        return $this;
    }

    /**
     * The named agent starts a run of the task through the Tasks command and is left acting.
     */
    public function startRun(string $task, string $agent): self
    {
        $this->journal->actAs($agent)->run(new StartTaskCommand($this->taskCalled($task)->id));

        return $this;
    }

    public function waitFor(string $task, string $prerequisite): self
    {
        $dependent = $this->taskCalled($task)->id;
        $this->journal->asOwner(new AddTaskWaitCommand($dependent, $this->taskCalled($prerequisite)->id));

        return $this;
    }

    public function skipWait(string $task, string $prerequisite, string $reason): self
    {
        $dependent = $this->taskCalled($task)->id;
        $this->journal->asOwner(new SkipTaskWaitCommand($dependent, $this->taskCalled($prerequisite)->id, $reason));

        return $this;
    }

    /**
     * The newest wait to start the named task, open or ended, whichever agent keeps it.
     */
    public function startWaitOf(string $task): TaskStartWait
    {
        return TaskStartWait::query()->acrossActors()->where('task_id', $this->taskCalled($task)->id)
            ->orderByDesc('id')->firstOrFail();
    }

    public function taskCalled(string $name): Task
    {
        return $this->aliases->model(Task::class, $name);
    }

    public function runOf(string $task, int $number): TaskRun
    {
        return TaskRunResolver::numberedFor($this->taskCalled($task), $number)->optional()->resolve()->getOrElse(null) ?? Assert::fail("{$task} has no run {$number}.");
    }

    public function currentRunOf(string $task): TaskRun
    {
        $run = TaskRunResolver::currentFor($this->taskCalled($task))->resolve();

        return $run->getOrCall(static fn () => Assert::fail("{$task} was never started."));
    }

    /**
     * The task is started and assigned to the named agent.
     */
    public function assertStarted(string $task, string $holderName): self
    {
        $this->currentRunOf($task);
        $holder = $this->journal->service(TaskHolderService::class)->holderOf($this->taskCalled($task));

        Assert::assertSame($this->journal->agentCalled($holderName)->id, $holder->get()->id, "{$holderName} does not hold {$task}.");

        return $this;
    }

    /**
     * The task the test named, handed to the scope to assert its runs and waits.
     *
     * @param  Closure(TestTask): mixed  $scope
     */
    public function withTask(string $task, Closure $scope): self
    {
        $this->taskCalled($task);
        $scope(new TestTask($this, $task));

        return $this;
    }

    /**
     * The run of the task holds exactly these log lines, in order.
     *
     * @param  list<string>  $lines
     */
    public function assertLog(string $task, int $run, array $lines): self
    {
        $logged = TaskLogEntry::query()
            ->ofTask($this->taskCalled($task)->id)
            ->where('run_number', $run)
            ->inSequenceOrder()
            ->pluck('text')
            ->all();

        Assert::assertSame($lines, $logged, "Run {$run} of {$task} holds other log lines.");

        return $this;
    }
}
