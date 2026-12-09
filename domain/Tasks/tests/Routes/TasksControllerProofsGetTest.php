<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use ArrayObject;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskVerification;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a task's Proofs tab by its own address.
 */
#[TestsRoute('GET', 'tasks.proofs')]
final class TasksControllerProofsGetTest extends GuardedRouteEntryTestCase
{
    /**
     * The task reads of a proofs selection: the route number turned into its id, then the task read under the viewer's
     * visibility.
     */
    private const int TASK_READS_OF_PROOFS = 2;

    public function test_the_task_opens_at_its_proofs_tab_with_only_that_tab_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.proofs', ['task' => $task->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('target.number', (string) $task->number)
                ->where('tab', 'proofs')
                ->has('proofs')
                ->missing('logs')
                ->missing('waitActions')
                ->missing('comments')
                ->etc());
    }

    public function test_a_partial_reload_of_another_value_reads_no_proofs(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        $reads = $this->readsOf(new TaskVerification(), new Task());

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.proofs', ['task' => $task->number]))
            ->assertInertia(function (AssertableInertia $page) use ($reads): void {
                $before = $reads->getArrayCopy();
                $page->reloadOnly('tab', fn (AssertableInertia $reload) => $reload
                    ->where('tab', 'proofs')
                    ->missing('proofs')
                    ->etc());

                $this->assertSame(0, $reads[self::proofTable()] - $before[self::proofTable()]);
            });
    }

    public function test_selecting_the_proofs_reads_the_task_by_number_and_visibility_and_one_bounded_page(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        $reads = $this->readsOf(new TaskVerification(), new Task());

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.proofs', ['task' => $task->number]))
            ->assertInertia(function (AssertableInertia $page) use ($reads): void {
                $before = $reads->getArrayCopy();
                $page->reloadOnly('proofs', fn (AssertableInertia $reload) => $reload
                    ->where('proofs.proofs', [])
                    ->etc());

                $this->assertSame(1, $reads[self::proofTable()] - $before[self::proofTable()]);
                $this->assertSame(self::TASK_READS_OF_PROOFS, $reads[self::taskTable()] - $before[self::taskTable()]);
            });
    }

    private static function proofTable(): string
    {
        return new TaskVerification()->getTable();
    }

    private static function taskTable(): string
    {
        return new Task()->getTable();
    }

    /**
     * Counts the queries that read each model's table, by table name, from now on.
     *
     * @return ArrayObject<string, int>
     */
    private function readsOf(Model ...$models): ArrayObject
    {
        $reads = new ArrayObject();

        foreach ($models as $model) {
            $reads[$model->getTable()] = 0;
        }

        $this->app->make(DatabaseManager::class)->listen(function (QueryExecuted $query) use ($reads): void {
            foreach ($reads as $table => $count) {
                $reads[$table] = $count + preg_match('/from ["`]?'.$table.'["`]?(\s|$)/i', $query->sql);
            }
        });

        return $reads;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number]);
    }
}
