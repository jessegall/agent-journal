<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Commands\PlanNotesReading\PlanNotesReadingCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Data\PlanNotesReadingData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanNotesReadingCommand::class)]
final class PlanNotesReadingTest extends EngineTestCase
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

    public function test_the_button_of_a_user_writes_an_approved_plan_with_a_task_for_each_note(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Buy milk')));
        $this->dispatch(new PlanNotesReadingCommand(new PlanNotesReadingData($agent->actorId(), 'none')));

        $plan = Plan::query()->sole();

        $this->assertSame($agent->actorId(), $plan->actor_id);
        $this->assertContains($plan->status, [PlanStatus::Approved, PlanStatus::Started]);
        $this->assertSame($user->actorId(), $plan->approved_by_actor_id->getOrElse(''));
        $this->assertCount(1, Phase::queryUnder(Plan::query())->sole()->taskIds());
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
