<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\TestExtension\Commands\ExtendNotesReading\ExtendNotesReadingCommand;
use Domain\TestExtension\Commands\PlanNotesReading\PlanNotesReadingCommand;
use Domain\TestExtension\Data\ExtendNotesReadingData;
use Domain\TestExtension\Data\PlanNotesReadingData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtendNotesReadingCommand::class)]
final class ExtendNotesReadingTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_a_job_adds_work_to_a_waiting_plan_and_leaves_it_waiting(): void
    {
        $agent = $this->agentActor();

        $this->actor();
        $this->app['auth']->forgetGuards();
        $this->dispatch(new PlanNotesReadingCommand(new PlanNotesReadingData($agent->actorId(), 'none')));

        $plan = Plan::query()->sole();
        $phase = $plan->phases()->sole();

        $this->dispatch(new ExtendNotesReadingCommand(new ExtendNotesReadingData($plan->id, 'none')));

        $this->assertSame(PlanStatus::AwaitingApproval, $plan->refresh()->status);
        $this->assertTrue($plan->approved_by_actor_id->isEmpty());
        $this->assertCount(1, $plan->phases()->findOrFail($phase->id)->taskIds());
        $this->assertSame(2, $plan->phases()->count());
    }

    public function test_the_yes_of_the_signed_in_user_approves_the_plan_the_work_is_added_to(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        $this->app['auth']->forgetGuards();
        $this->dispatch(new PlanNotesReadingCommand(new PlanNotesReadingData($agent->actorId(), 'none')));
        $this->actingAs($user);

        $plan = Plan::query()->sole();

        $this->dispatch(
            new ExtendNotesReadingCommand(new ExtendNotesReadingData($plan->id, 'none')),
        );

        $this->assertContains($plan->refresh()->status, [PlanStatus::Approved, PlanStatus::Started]);
        $this->assertSame($user->actorId(), $plan->approved_by_actor_id->getOrElse(''));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
