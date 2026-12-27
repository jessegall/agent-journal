<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Http\Controllers\ShowAutomationHistoryController;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAutomationHistoryController::class)]
final class ShowAutomationHistoryControllerTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_the_newest_run_comes_first_with_why_it_ran_and_what_it_did(): void
    {
        $maker = $this->actor();
        $automation = $this->automationAt('2027-02-01T10:30');

        $this->withoutDesks();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $this->travel(1)->minutes();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('second')));

        $history = $this->getJson("/automations/{$automation->id}/history")->assertSuccessful();
        $newest = AutomationRun::query()->where('status', RunStatus::Succeeded)->sole();

        $this->assertCount(2, $history->json('runs'));
        $this->assertSame($newest->id, $history->json('runs.0.id'));
        $this->assertSame('2027-02-01T08:01:00Z', $history->json('runs.0.at'));
        $this->assertSame(__('automation.run_cause.run_now'), $history->json('runs.0.cause'));
        $this->assertSame("/desks/{$maker->actorId()}/notes/{$newest->id}", $history->json('runs.0.href'));
        $this->assertNull($history->json('runs.0.tryAgain'));
        $this->assertTrue($history->json('runs.1.hasFailed'));
        $this->assertSame(__('automation.refused.action_unavailable'), $history->json('runs.1.reason'));
        $this->assertNotNull($history->json('runs.1.tryAgain.href'));
    }

    public function test_its_buttons_try_a_run_again_and_run_the_automation_now(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->withoutDesks();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $history = $this->getJson("/automations/{$automation->id}/history");

        $this->post($history->json('runs.0.tryAgain.href'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('fixture_bookmarks', 1);

        $history = $this->getJson("/automations/{$automation->id}/history");

        $this->post($history->json('runNow.href'))->assertSessionHasNoErrors();
        $this->post($history->json('runNow.href'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('automation_runs', 2);
        $this->assertDatabaseCount('fixture_bookmarks', 2);
    }

    public function test_who_may_only_read_sees_the_runs_without_buttons(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->withoutDesks();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $this->actor();

        $history = $this->getJson("/automations/{$automation->id}/history")->assertSuccessful();

        $this->assertCount(1, $history->json('runs'));
        $this->assertNull($history->json('runs.0.tryAgain'));
        $this->assertNull($history->json('runNow'));
    }
}
