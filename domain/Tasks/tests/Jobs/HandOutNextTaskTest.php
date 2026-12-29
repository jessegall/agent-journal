<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutNextTask;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Domain\Tasks\Support\NextTaskReader;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(HandOutNextTask::class)]
final class HandOutNextTaskTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsOnlineAgents;

    public function test_a_turns_end_asks_no_more_with_a_hundred_agents_and_five_hundred_tasks(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->shareOneAccount();
        $first = $this->onlineAgent();
        $this->fillWithTasks([$first], 5, 1000);
        $few = $this->queriesOfTurnEnd($first);

        $agents = array_map(fn (int $number): Actor => $this->onlineAgent(), range(1, 99));
        $this->fillWithTasks($agents, 495, 2000);
        $many = $this->queriesOfTurnEnd($agents[0]);

        $this->assertSame($few, $many);
    }

    public function test_a_strong_agent_leaves_an_easy_task_to_a_cheaper_one_with_nothing_to_do(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $strong = $this->onlineAgent('gpt-6.3-astra');
        $cheap = $this->onlineAgent('gpt-6-luna');
        $taskId = $this->unassignedTask(complexity: 1)->id;

        $this->assertTrue($this->app->make(NextTaskReader::class)->openTaskOf($strong->actorId())->isEmpty());

        $this->handOutNextTo($strong);

        $this->assertTrue($this->taskNow($taskId)->isHeldBy($cheap));
    }

    public function test_a_strong_agent_takes_the_easy_task_when_nobody_cheaper_has_nothing_to_do(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $strong = $this->onlineAgent('gpt-6.3-astra');
        $cheap = $this->onlineAgent('gpt-6-luna');
        $first = $this->unassignedTask(complexity: 1)->id;
        $this->handOutNextTo($cheap);
        $second = $this->unassignedTask(complexity: 1)->id;

        $this->handOutNextTo($strong);

        $this->assertTrue($this->taskNow($first)->isHeldBy($cheap));
        $this->assertTrue($this->taskNow($second)->isHeldBy($strong));
    }

    public function test_an_agent_that_gets_nothing_wakes_the_cheaper_one_once(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $strong = $this->onlineAgent('gpt-6.3-astra');
        $this->onlineAgent('gpt-6-luna');
        $this->unassignedTask(complexity: 1);
        Queue::fake([HandOutNextTask::class]);

        $this->handOutNextTo($strong);

        Queue::assertPushed(HandOutNextTask::class, 1);
    }

    /**
     * Hands the agent its next task as the queue does.
     */
    private function handOutNextTo(Actor $agent): void
    {
        $this->app->call([new HandOutNextTask($agent->actorId()), 'handle']);
    }

    /**
     * How many questions of the database the end of the agent's turn takes.
     */
    private function queriesOfTurnEnd(Actor $agent): int
    {
        $settle = new SettleFreeAgent($agent->actorId());

        return count($this->questionsOf(fn () => $this->app->call([$settle, 'handle'])));
    }

    /**
     * Gives the agents so many open tasks, one after another, numbered after the start.
     *
     * @param  list<Actor>  $holders
     */
    #[WritesRecords('more tasks than commands make in the time of a test')]
    private function fillWithTasks(array $holders, int $count, int $start): void
    {
        $tasks = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $holders[0]->actorId(),
            'number' => $start + $number,
            'title' => "Fix socket {$number}",
            'status' => TaskStatus::Open->value,
            'holder_actor_id' => $holders[$number % count($holders)]->actorId(),
            'holding' => TaskHolding::Held->value,
            'place' => TaskPlace::Outside->value,
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        DB::table('tasks')->insert($tasks);
    }
}
