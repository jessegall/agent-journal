<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\OverviewReader;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Skills\Journal\JournalSkill;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;

/**
 * What every agent reads at its start stays about as small as it is.
 */
#[TestSubject(JournalSkill::class)]
final class AgentStartSizeTest extends EngineTestCase
{
    use CopiesRecords;
    use SeedsAccounts;
    use SeedsPlans;
    use StartsPlans;

    /**
     * The most letters of the skill The journal, a tenth over what it holds now.
     */
    private const int MOST_SKILL_LETTERS = 10_730;

    /**
     * The most letters of the overview of an agent with a plan of a hundred finished tasks, with the lines on how to write.
     */
    private const int MOST_OVERVIEW_LETTERS = 860;

    public function test_the_skill_on_the_journal_and_the_overview_of_a_long_plan_stay_small(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();

        $this->planOfAHundredFinishedTasks($agent);

        $skill = strlen($this->app->make(PublishedTextReader::class)->textOf($agent->actorId())->get());
        $overview = strlen(implode("\n", $this->app->make(OverviewReader::class)->textsFor($agent)));

        $this->assertLessThanOrEqual(self::MOST_SKILL_LETTERS, $skill);
        $this->assertLessThanOrEqual(self::MOST_OVERVIEW_LETTERS, $overview);
    }

    /**
     * A started plan of the agent with a hundred finished tasks and one open.
     */
    #[WritesRecords('more finished tasks than a test has time to make one by one')]
    private function planOfAHundredFinishedTasks(Actor $agent): void
    {
        [$plan, $done] = $this->asActor($agent, function (): array {
            $data = CreatePlanData::new(title: 'Ship it', brief: 'Release 6.');
            $plan = $this->dispatch(new CreatePlanCommand($data));
            $phase = $this->phaseOf($plan);
            $done = $this->taskIn($phase, 'Make the page of the settings keep what was chosen');

            $this->taskIn($phase, 'Show the settings on the page');

            return [$plan, $done];
        });

        $this->startPlan($plan->id);

        $complete = new UpdateTaskCommand($done->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        $this->asActor($agent, fn (): TaskResource => $this->dispatch($complete));

        $place = (array) DB::table('plan_phase_tasks')->where('task_id', $done->id)->first();
        $copies = [];

        foreach ($this->copyRecord('tasks', $done->id, 99) as $at => $taskId) {
            $id = strtolower((string) Str::ulid());

            $copies[] = [
                ...$place,
                'id' => $id,
                'task_id' => $taskId,
                'position' => $at + 3,
            ];
        }

        DB::table('plan_phase_tasks')->insert($copies);
    }
}
