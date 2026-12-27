<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TryAutomationRunAgainCommand::class)]
final class TryAutomationRunAgainTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_the_same_run_does_its_work_after_all_and_uses_nothing_of_the_limit(): void
    {
        $this->actor();

        $automation = $this->automationAt(
            '2027-02-01T10:30',
            repeat: RepeatData::from(['type' => RepeatType::EveryDay]),
            limit: Limit::Hourly,
        );
        $failed = $this->failedRun($automation);

        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($automation->id)->status);

        $this->tryAgain($automation->id, $failed->id);

        $run = AutomationRun::query()->sole();

        $this->assertSame($failed->id, $run->id);
        $this->assertSame(RunStatus::Succeeded, $run->status);
        $this->assertTrue($run->reason->isEmpty());
        $this->assertDatabaseCount('fixture_bookmarks', 1);
        $this->assertSame(AutomationStatus::On, $this->stored($automation->id)->status);
    }

    public function test_an_automation_without_a_next_time_is_done_after_it(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30', limit: Limit::Once);
        $failed = $this->failedRun($automation);

        $this->tryAgain($automation->id, $failed->id);

        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);
    }

    public function test_work_that_was_done_while_its_answer_got_lost_is_not_done_twice(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));

        new PerformAutomationRun($run->id)->failed();

        $again = $this->tryAgain($automation->id, $run->id);

        $this->assertSame($run->id, $again->id);
        $this->assertSame(RunStatus::Succeeded, $again->status);
        $this->assertDatabaseCount('automation_runs', 1);
        $this->assertDatabaseCount('fixture_bookmarks', 1);
    }

    public function test_an_older_failure_leaves_an_automation_that_needs_someone_as_it_is(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $older = $this->failedRun($automation);
        $version = $this->stored($automation->id)->version;

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(true, $version)));
        $this->failedRun($automation, 'second');

        $this->tryAgain($automation->id, $older->id);

        $this->assertSame(RunStatus::Succeeded, AutomationRun::query()->findOrFail($older->id)->status);
        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($automation->id)->status);
    }

    public function test_a_run_of_another_automation_is_not_found(): void
    {
        $this->actor();

        $first = $this->automationAt('2027-02-01T10:30');
        $second = $this->automationAt('2027-02-01T10:30');
        $failed = $this->failedRun($first);

        $this->assertThrows(fn () => $this->tryAgain($second->id, $failed->id), ModelNotFoundException::class);
        $this->assertSame(RunStatus::Failed, AutomationRun::query()->sole()->status);
    }

    /**
     * A run that failed as the domain of its action was off, which is on again.
     */
    private function failedRun(AutomationResource $automation, string $requestKey = 'first'): AutomationRun
    {
        $this->withoutDesks();

        $run = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new($requestKey)));

        $this->withDesks();

        return AutomationRun::query()->findOrFail($run->id);
    }

    /**
     * The run as it is after it was tried again.
     */
    private function tryAgain(string $automationId, string $runId): AutomationRunResource
    {
        return $this->dispatch(new TryAutomationRunAgainCommand($automationId, $runId));
    }
}
