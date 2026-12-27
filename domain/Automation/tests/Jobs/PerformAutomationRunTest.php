<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Jobs;

use App\Engine\Actors\CurrentActor;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(PerformAutomationRun::class)]
#[TestSubject(PerformAutomationRun::class)]
final class PerformAutomationRunTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_a_worker_that_died_after_the_work_finds_the_receipt_when_it_tries_again(): void
    {
        $maker = $this->actor();
        $job = $this->jobFor('What is missing?');

        $this->work($job);
        $this->work($job);

        $this->assertDatabaseCount('fixture_bookmarks', 1);
        $this->assertDatabaseHas('fixture_bookmarks', ['actor_id' => $maker->actorId()]);
        $this->assertSame(RunStatus::Succeeded, AutomationRun::query()->sole()->status);
    }

    public function test_refused_work_fails_its_run_with_the_reason_and_takes_back_what_it_did(): void
    {
        $this->actor();

        $this->work($this->jobFor('refuse'));

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(__('automation.refused.time_passed'), $run->reason->get());
        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($run->automation_id)->status);
        $this->assertDatabaseCount('fixture_bookmarks', 0);
    }

    public function test_an_action_whose_domain_is_off_makes_the_automation_need_someone(): void
    {
        $this->actor();

        $job = $this->jobFor('What is missing?');

        $this->withoutDesks();

        $this->work($job);

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(__('automation.refused.action_unavailable'), $run->reason->get());
        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($run->automation_id)->status);
    }

    public function test_a_run_the_queue_gave_up_on_fails(): void
    {
        $this->actor();

        $job = $this->jobFor('break');

        $job->failed();

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertTrue($run->reason->isDefined());
    }

    public function test_a_run_that_is_gone_is_no_work(): void
    {
        $this->actor();
        $this->work(new PerformAutomationRun((string) Str::ulid()));

        $this->assertDatabaseCount('fixture_bookmarks', 0);
    }

    /**
     * The job of a new run of an automation that writes the note.
     */
    private function jobFor(string $text): PerformAutomationRun
    {
        $automation = $this->automationAt('2027-02-01T10:30', $text);
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        return new PerformAutomationRun($run->id);
    }

    /**
     * Runs the job as a worker does, which acts as nobody.
     */
    private function work(PerformAutomationRun $job): void
    {
        $this->app->make(CurrentActor::class)->withoutActor(fn () => $this->app->call([$job, 'handle']));
    }
}
