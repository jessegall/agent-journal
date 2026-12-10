<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\CommandRefusal;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The plan graph's Suggest keeps a suggestion that drops the waits phase order or other waits
 * already imply, Apply makes it as one version-checked change, and Undo puts the earlier waits back.
 */
#[TestsMachinery(PlanGraphEditor::class)]
final class PlanGraphEditorEditingTest extends TestCase
{
    use RefreshHookDatabase;

    private User $owner;

    private Plan $plan;

    /**
     * @var array<string, Task>
     */
    private array $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->journal->installProfiles()->owner()->ownerUser();

        $made = $this->journal->fixtures(TaskFixtureBuilder::class)
            ->task('Design the graph')
            ->task('Build the graph')
            ->task('Ship the graph');

        $this->tasks = [
            'design' => $made->taskCalled('Design the graph'),
            'build' => $made->taskCalled('Build the graph'),
            'ship' => $made->taskCalled('Ship the graph'),
        ];

        $this->plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Ship', title: 'Ship the graph')
            ->withPlan('Ship', fn (TestPlan $plan) => $plan
                ->addPhase('Design')->withPhase('Design', fn (TestPhase $phase) => $phase
                ->withTasks($this->tasks['design']->assignmentIdentity()))->addPhase('Build'))
            ->withPhase('Build', fn (TestPhase $phase) => $phase
                ->withTasks($this->tasks['build']->assignmentIdentity(), $this->tasks['ship']->assignmentIdentity()))
            ->planCalled('Ship');

        $this->wait('ship', 'design');
        $this->wait('ship', 'build');
        $this->wait('build', 'design');
    }

    public function test_apply_keeps_only_the_waits_phase_order_and_other_waits_do_not_already_give(): void
    {
        $this->graphAction('suggest')->assertRedirect();
        $this->graphAction('apply')->assertRedirect();

        $this->assertSame([['ship', 'build']], $this->waits());

        $this->graphAction('apply')->assertInertiaFlash(CommandRefusal::CODE_FLASH_KEY, 'plan-graph-change-missing');
    }

    public function test_the_graph_read_after_suggest_carries_the_suggestion_and_offers_apply(): void
    {
        $graph = 'graph';

        $this->graphAction('suggest');

        $this->actingAs($this->owner)->get("/plans/{$this->plan->number}/graph")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where("{$graph}.destinations.apply", "/plans/{$this->plan->number}/graph/apply")
                ->has("{$graph}.suggestion.edges", 1)
                ->missing("{$graph}.destinations.undo"));
    }

    public function test_undo_restores_the_original_waits_once(): void
    {
        $this->graphAction('suggest');
        $this->graphAction('apply');

        $this->graphAction('undo')->assertRedirect();

        $this->assertEqualsCanonicalizing([['ship', 'design'], ['ship', 'build'], ['build', 'design']], $this->waits());

        $this->graphAction('undo')->assertInertiaFlash(CommandRefusal::CODE_FLASH_KEY, 'plan-graph-change-missing');
    }

    public function test_undo_is_refused_once_the_waits_changed_again(): void
    {
        $this->graphAction('suggest');
        $this->graphAction('apply');
        $this->wait('ship', 'design');

        $this->graphAction('undo')->assertInertiaFlash(CommandRefusal::CODE_FLASH_KEY, 'task-graph-changed');

        $this->assertEqualsCanonicalizing([['ship', 'build'], ['ship', 'design']], $this->waits());
    }

    private function graphAction(string $action): TestResponse
    {
        return $this->actingAs($this->owner)->from("/plans/{$this->plan->number}/graph")
            ->post("/plans/{$this->plan->number}/graph/{$action}", ['planId' => $this->plan->id]);
    }

    private function wait(string $dependent, string $prerequisite): void
    {
        $this->tasks[$dependent]->createTaskDependency($this->tasks[$prerequisite], ActorReference::system());
    }

    /**
     * @return list<array{string, string}>
     */
    private function waits(): array
    {
        $names = array_flip(array_map(fn (Task $task) => $task->id, $this->tasks));

        return TaskDependency::query()->orderBy('created_at')->get()
            ->map(
                fn (TaskDependency $wait) => [
                    $names[$wait->dependent_task_id],
                    $names[$wait->prerequisite_task_id],
                ],
            )->all();
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
