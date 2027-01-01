<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\RestartDroppedAgent\RestartDroppedAgentCommand;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Core\Agents\Events\GoalRestartGivenUp;
use Domain\Core\Agents\Support\HeldGoalWork;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\AddsMadeUpGoals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\MadeUpRecord;

#[TestSubject(HeldGoalWork::class)]
final class HeldGoalWorkTest extends EngineTestCase
{
    use AddsMadeUpGoals;
    use SeedsOnlineAgents;

    public function test_of_ten_waiting_goals_and_one_ready_only_the_ready_one_brings_the_agent_back(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $goals = $this->addMadeUpGoals();

        $waiting = array_map(
            static fn (int $number): GoalItem => self::heldGoal($agent, "waiting-{$number}", new Some('Waits.')),
            range(1, 10),
        );

        $unneeded = new MadeUpRecord();

        $unneeded->isStillNeeded = false;

        $goals->held = [
            ...$waiting,
            self::heldGoal($agent, 'unneeded', record: $unneeded),
            self::heldGoal($agent, 'ready'),
        ];

        $works = $this->app->make(HeldGoalWork::class)->openWorkOf([$agent->actorId()]);

        $this->assertSame(['made_up:ready'], array_map(self::recordOf(...), $works));
    }

    public function test_a_started_task_is_work_until_the_agent_waits_for_an_answer(): void
    {
        $this->holdHandOuts();

        $user = $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->startedTaskOf($agent);
        $held = $this->app->make(HeldGoalWork::class);
        $chat = $this->openInbox('Talk', [$user, $agent]);

        $this->workInRun($agent, $chat->id);

        $before = $held->openWorkOf([$agent->actorId()]);
        $data = CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.');

        $this->asActor($agent, fn (): mixed => $this->dispatch(new CreateQuestionCommand($data)));

        $after = $held->openWorkOf([$agent->actorId()]);

        $this->assertSame(["task:{$taskId}"], array_map(self::recordOf(...), $before));
        $this->assertSame([], $after);
    }

    #[WritesRecords('the three tries made, which would each take a whole run here')]
    public function test_the_give_up_is_said_once_for_each_goal_after_the_last_try(): void
    {
        $this->holdHandOuts();

        $this->actor();

        $agent = $this->onlineAgent();

        $this->startedTaskOf($agent);

        DB::table('agent_restarts')->insert([
            'id' => (string) Str::ulid(),
            'actor_id' => $agent->actorId(),
            'run_id' => (string) Str::ulid(),
            'tries' => 3,
            'due_at' => now()->subSecond(),
        ]);

        $this->journal->dispatched([
            new RestartDroppedAgentCommand($agent->actorId()),
            new RestartDroppedAgentCommand($agent->actorId()),
        ], static function (AssertableJournal $journal): void {
            $journal->assertRaised(GoalRestartGivenUp::class, times: 1);
        });
    }

    /**
     * The id of a task the agent started.
     */
    private function startedTaskOf(Actor $agent): string
    {
        $taskId = $this->taskFor($agent)->id;
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));

        return $taskId;
    }

    /**
     * A goal of the made-up kind the agent holds and is started again for.
     *
     * @param  Actor  $agent
     * @param  string  $id
     * @param  Option<string>  $waitReason
     * @param  MadeUpRecord  $record
     */
    private static function heldGoal(
        Actor $agent,
        string $id,
        Option $waitReason = new None(),
        MadeUpRecord $record = new MadeUpRecord(),
    ): GoalItem {
        return new GoalItem(
            actorId: $agent->actorId(),
            record: new RecordReference('made_up', $id),
            goal: $record,
            holderRevision: 1,
            sentence: 'Return the book.',
            name: 'Odes',
            priority: 20,
            isActive: $waitReason->isEmpty(),
            waitReason: $waitReason,
            restartWords: new Some('Go on with the book.'),
        );
    }

    /**
     * The record of the work as text.
     */
    private static function recordOf(OpenWork $work): string
    {
        return $work->record->toText();
    }
}
