<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Data\ChainData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\WritePlan\WritePlanCommand;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlanFilters;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WritePlanCommand::class)]
final class WritePlanTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_job_that_hands_in_a_yes_writes_a_plan_that_waits(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        // A queued job acts as whoever queued it, and nobody is signed in there.
        $this->app['auth']->forgetGuards();

        $plan = $this->written($agent, PlanApproval::OfSignedInUser);

        $this->assertNotApproved($plan);
        $this->assertSame($user->actorId(), $this->current()->actor()->actorId());
    }

    public function test_a_tool_of_an_agent_cannot_hand_in_a_yes(): void
    {
        $agent = $this->agentActor();

        $this->actor();
        $this->current()->actAs($agent);

        $this->assertNotApproved($this->written($agent, PlanApproval::OfSignedInUser));
    }

    public function test_nobody_hands_in_a_yes(): void
    {
        $agent = $this->agentActor();

        $plan = $this->current()->withoutActor(fn (): PlanContract => $this->written($agent, PlanApproval::OfSignedInUser));

        $this->assertNotApproved($plan);
    }

    public function test_the_yes_of_a_user_who_is_not_the_one_signed_in_is_not_taken(): void
    {
        $agent = $this->agentActor();
        $other = $this->actor();

        $this->actor();
        $this->current()->actAs($other);

        $this->assertNotApproved($this->written($agent, PlanApproval::OfSignedInUser));
    }

    public function test_the_yes_of_the_signed_in_user_is_not_taken_from_an_automation(): void
    {
        $agent = $this->agentActor();

        $this->actor();

        $this->app->make(CauseChain::class)->follow(ChainData::startedBy('run', 'automation:one'));

        $this->assertNotApproved($this->written($agent, PlanApproval::OfSignedInUser));
    }

    public function test_a_plan_without_a_yes_waits_although_a_user_is_signed_in(): void
    {
        $agent = $this->agentActor();

        $this->actor();

        $this->assertNotApproved($this->written($agent, PlanApproval::LeftToUser));
    }

    public function test_the_yes_of_the_signed_in_user_approves_the_plan_and_is_kept(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        $plan = $this->written($agent, PlanApproval::OfSignedInUser);

        $this->assertContains($plan->status, [PlanStatus::Approved, PlanStatus::Started]);
        $this->assertSame($user->actorId(), $plan->approvedByActorId->getOrElse(''));
    }

    public function test_the_plan_its_phases_and_their_tasks_are_the_agents(): void
    {
        $agent = $this->agentActor();

        $this->actor();

        $written = $this->written($agent, PlanApproval::LeftToUser);
        $plan = Plan::query()->findOrFail($written->id);

        $this->assertSame($agent->actorId(), $written->actorId);
        $this->assertSame(['Build', 'Release'], $plan->phases()->inOrder()->pluck('title')->all());

        $tasks = $this->domain(TasksApi::class)->findManyById(
            $this->domain(PlansApi::class)->findFirst(PlanFilters::all()->withTasks()->only($plan->id))->get()->taskIds(),
        );

        $this->assertSame(['Wire it', 'Ship it'], $tasks->pluck('title')->values()->all());

        $this->assertSame(
            [$agent->actorId()],
            $tasks->map(static fn ($task): string => $task->holderActorId->getOrElse(''))->unique()->values()->all(),
        );

        $this->assertSame([TaskStatus::Open], $tasks->pluck('status')->unique(strict: true)->values()->all());
    }

    public function test_nothing_is_written_when_one_task_cannot_be(): void
    {
        $agent = $this->agentActor();

        $this->actor();

        try {
            $this->domain(PlansApi::class)->write(
                $agent->actorId(),
                title: 'Ship it',
                brief: 'Release 6.',
                projectId: 'no such project',
                phases: [['title' => 'Build', 'goal' => 'It runs.', 'tasks' => [['title' => 'Wire it', 'brief' => 'Do it.']]]],
            );

            $this->fail('The plan was written.');
        } catch (\Throwable) {
            $this->assertSame(0, Plan::query()->count());
        }
    }

    public function test_work_a_job_adds_to_an_approved_plan_makes_it_wait_again(): void
    {
        $agent = $this->agentActor();

        $this->actor();

        $plan = $this->written($agent, PlanApproval::OfSignedInUser);

        $this->app['auth']->forgetGuards();

        $added = $this->domain(PlansApi::class)->addPhases(
            $plan->id,
            'none',
            [['title' => 'Report', 'goal' => 'It is told.', 'tasks' => [['title' => 'Tell it', 'brief' => 'Do it.']]]],
            PlanApproval::OfSignedInUser,
        );

        $this->assertNotApproved($added);
    }

    public function test_the_yes_of_the_signed_in_user_approves_the_added_tasks_again(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        $plan = $this->written($agent, PlanApproval::OfSignedInUser);
        $phase = Plan::query()->findOrFail($plan->id)->phases()->inOrder()->firstOrFail();

        $added = $this->domain(PlansApi::class)->addTasks(
            $plan->id,
            $phase->id,
            'none',
            [['title' => 'Tell it', 'brief' => 'Do it.']],
            PlanApproval::OfSignedInUser,
        );

        $this->assertContains($added->status, [PlanStatus::Approved, PlanStatus::Started]);
        $this->assertSame($user->actorId(), $added->approvedByActorId->getOrElse(''));
        $this->assertCount(2, $phase->refresh()->taskIds());
    }

    private function written(Actor $agent, PlanApproval $approval): PlanContract
    {
        return $this->domain(PlansApi::class)->write(
            $agent->actorId(),
            title: 'Ship it',
            brief: 'Release 6.',
            projectId: 'none',
            phases: [
                ['title' => 'Build', 'goal' => 'It runs.', 'tasks' => [['title' => 'Wire it', 'brief' => 'Do it.']]],
                ['title' => 'Release', 'goal' => 'It is out.', 'tasks' => [['title' => 'Ship it', 'brief' => 'Do it.']]],
            ],
            approval: $approval,
        );
    }

    private function assertNotApproved(PlanContract $plan): void
    {
        $this->assertSame(PlanStatus::AwaitingApproval, $plan->status);
        $this->assertTrue($plan->approvedByActorId->isEmpty());
    }
}
