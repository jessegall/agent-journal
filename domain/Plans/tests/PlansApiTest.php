<?php

declare(strict_types=1);

namespace Domain\Plans\Tests;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use Domain\Plans\Contracts;
use Domain\Plans\Data\PlanProgressData;
use Domain\Plans\Dto\PlanStanding;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\PlanFilters;
use Domain\Plans\PlansApi;
use Domain\Plans\PlanStandings;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PlansApi::class)]
final class PlansApiTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsPlans;

    public function test_a_plan_is_found_with_whose_it_is_and_where_it_stands(): void
    {
        $plan = $this->plan();
        $plans = $this->domain(Contracts\PlansApi::class);

        $found = $plans->findOrFailById($plan->id);

        $this->assertSame($plan->number, $found->number);
        $this->assertSame('Ship it', $found->title);
        $this->assertSame($plan->actorId, $found->actorId);
        $this->assertSame(PlanStatus::Draft, $found->status);
        $this->assertSame(route('plans.show', $plan->id), $found->address());
        $this->assertTrue($plans->findById('01aaaaaaaaaaaaaaaaaaaaaaaa')->isEmpty());
    }

    public function test_the_tasks_stand_in_the_order_of_the_phases(): void
    {
        $plan = $this->plan();
        $build = $this->phaseOf($plan);
        $release = $this->phaseOf($plan);

        $last = $this->taskIn($release)->id;
        $first = $this->taskIn($build)->id;
        $second = $this->taskIn($build)->id;

        $found = $this->domain(Contracts\PlansApi::class)->findFirst(PlanFilters::all()->withTasks())->get();

        $this->assertSame([$first, $second, $last], $found->taskIds());
    }

    public function test_the_phases_stand_in_their_order_with_what_they_are_for_and_their_tasks(): void
    {
        $plan = $this->plan();
        $build = $this->phaseOf($plan);
        $release = $this->phaseOf($plan);
        $task = $this->taskIn($build)->id;

        $phases = $this->domain(Contracts\PlansApi::class)
            ->findFirst(PlanFilters::all()->withTasks()->only($plan->id))
            ->get()
            ->phasesInOrder();

        $this->assertSame([$build->id, $release->id], array_column($phases, 'id'));
        $this->assertSame([[$task], []], array_column($phases, 'taskIds'));
        $this->assertSame(['Build', 'It runs.'], [$phases[0]->title, $phases[0]->goal]);
        $this->assertGreaterThan($phases[0]->position, $phases[1]->position);
    }

    public function test_the_phases_are_refused_when_they_were_not_asked_for(): void
    {
        $found = $this->domain(Contracts\PlansApi::class)->findOrFailById($this->plan()->id);

        $this->expectException(RelationNotSelected::class);

        $found->phasesInOrder();
    }

    public function test_the_tasks_are_refused_when_they_were_not_asked_for(): void
    {
        $found = $this->domain(Contracts\PlansApi::class)->findOrFailById($this->plan()->id);

        $this->expectException(RelationNotSelected::class);

        $found->taskIds();
    }

    public function test_how_far_each_plan_is_counts_the_tasks_that_are_still_there(): void
    {
        $begun = $this->plan();
        $empty = $this->plan();
        $phase = $this->phaseOf($begun);

        $this->moveTo($this->taskIn($phase)->id, TaskStatus::Completed);
        $this->moveTo($this->taskIn($phase)->id, TaskStatus::Testing);

        $this->taskIn($phase);
        $this->dispatch(new DeleteTaskCommand($this->taskIn($phase)->id));

        $standings = $this->domain(Contracts\PlansApi::class)->findMany(
            PlanFilters::all()->only($empty->id, $begun->id),
            $this->app->make(PlanStandings::class),
        );

        $this->assertSame([$empty->id, $begun->id], $standings->keys()->all());
        $this->assertSame([0, 0, 0], $this->countsOf($standings[$empty->id]->progress));
        $this->assertSame([1, 1, 3], $this->countsOf($standings[$begun->id]->progress));
        $this->assertSame($begun->title, $standings[$begun->id]->plan->title);
    }

    public function test_many_plans_take_no_more_queries_than_one(): void
    {
        $first = $this->plan();

        $this->taskIn($this->phaseOf($first));

        $tablesOfOne = $this->tablesAskedBy(fn (): array => $this->standingsOf($first->id));

        $second = $this->plan();

        $this->taskIn($this->phaseOf($second));
        $this->taskIn($this->phaseOf($second));

        $tablesOfTwo = $this->tablesAskedBy(fn (): array => $this->standingsOf($first->id, $second->id));

        // The fourth reads the places of the tasks, and names first the phases whose position comes with them.
        $this->assertSame(['plans', 'plan_phases', 'plan_phase_tasks', 'plan_phases', 'tasks'], $tablesOfOne);
        $this->assertSame($tablesOfOne, $tablesOfTwo);
    }

    /**
     * How far the plans are, with their tasks.
     *
     * @param  string  ...$planIds
     * @return array<string, PlanStanding>
     */
    private function standingsOf(string ...$planIds): array
    {
        $filters = PlanFilters::all()->withTasks()->only(...$planIds);

        return $this->domain(Contracts\PlansApi::class)
            ->findMany($filters, $this->app->make(PlanStandings::class))
            ->all();
    }

    /**
     * The tasks that are done, in testing and there in all.
     *
     * @param  PlanProgressData  $progress
     * @return array{int, int, int}
     */
    private function countsOf(PlanProgressData $progress): array
    {
        return [$progress->done, $progress->testing, $progress->total];
    }

    /**
     * @return void
     */
    private function moveTo(string $taskId, TaskStatus $status): void
    {
        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus($status)));
    }
}
