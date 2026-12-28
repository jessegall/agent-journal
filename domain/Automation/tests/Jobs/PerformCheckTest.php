<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Jobs;

use Domain\Automation\Commands\BeginCheck\BeginCheckCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\DeskCheckRunner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\StartsChecks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PerformCheck::class)]
final class PerformCheckTest extends EngineTestCase
{
    use MakesAutomations;
    use StartsChecks;

    public function test_a_check_that_takes_half_an_hour_stays_the_only_one_and_gives_its_own_result(): void
    {
        $check = $this->dueCheck();
        $attempt = $this->attemptOf($check);

        $this->travel(20)->minutes();

        $this->startDueChecks();

        $work = function () use ($check, $attempt): CheckResultData {
            $this->travel(30)->minutes();
            $this->startDueChecks();

            $this->assertSame($attempt, $this->attemptOf($check));
            $this->assertTrue($this->stored($check->id)->check_state->isEmpty());

            return CheckResultData::exited(0, 'passed');
        };

        $this->app->instance(DeskCheckRunner::class, new DeskCheckRunner($work));

        $this->perform($check, $attempt);

        Queue::assertPushed(PerformCheck::class, 1);

        $stored = $this->stored($check->id);

        $this->assertTrue($stored->check_attempt->isEmpty());
        $this->assertSame(CheckStatus::Passing, $stored->check_state->get()->result->status);
        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_duplicate_job_and_a_check_of_the_same_command_do_not_run_the_runner_twice(): void
    {
        $check = $this->dueCheck();
        $attempt = $this->attemptOf($check);
        $trigger = $this->stored($check->id)->trigger;
        $other = $this->automationOn($trigger);

        $this->travel(5)->minutes();
        $this->startDueChecks();

        $otherAttempt = $this->attemptOf($other);
        $executions = 0;

        $work = function () use ($check, $attempt, $other, $otherAttempt, &$executions): CheckResultData {
            $this->assertSame(1, ++$executions);

            $this->perform($check, $attempt);
            $this->assertSame($attempt, $this->attemptOf($check));

            $this->perform($other, $otherAttempt);
            $this->assertSame(CheckStatus::Running, $this->stored($other->id)->check_state->get()->result->status);

            return CheckResultData::exited(0, 'passed');
        };

        $this->app->instance(DeskCheckRunner::class, new DeskCheckRunner($work));

        $this->perform($check, $attempt);

        $result = $this->stored($check->id)->check_state->get()->result;
        $this->assertSame(CheckStatus::Passing, $result->status);
        $this->assertSame('passed', $result->output);
        $this->assertDatabaseEmpty('automation_check_executions');
    }

    public function test_a_check_whose_worker_died_is_started_again_once_its_reservation_expires(): void
    {
        $check = $this->dueCheck();
        $lost = $this->attemptOf($check);

        $this->travel(10)->minutes();
        $this->dispatch(new BeginCheckCommand($check->id, $lost));

        $this->travel(BoundedCheck::RESERVATION_SECONDS_LIMIT - 1)->seconds();
        $this->startDueChecks();

        Queue::assertPushed(PerformCheck::class, 1);

        $this->travel(1)->seconds();

        $this->startDueChecks();

        Queue::assertPushed(PerformCheck::class, 2);

        $next = $this->stored($check->id);

        $this->assertNotSame($lost, $next->check_attempt->get());

        $this->travel(1)->minute();
        $this->perform($check, $lost);

        $kept = $this->stored($check->id);

        $this->assertSame($next->check_attempt->get(), $kept->check_attempt->get());
        $this->assertSame((string) $next->check_at->get(), (string) $kept->check_at->get());
    }

    public function test_a_check_that_was_switched_off_while_it_waited_runs_no_command(): void
    {
        $check = $this->dueCheck();
        $attempt = $this->attemptOf($check);
        $version = $this->stored($check->id)->version;

        $this->dispatch(new SwitchAutomationCommand($check->id, SwitchAutomationData::new(false, $version)));

        $this->app->instance(DeskCheckRunner::class, new DeskCheckRunner(
            fn (): CheckResultData => $this->fail('The command ran.'),
        ));

        $this->perform($check, $attempt);

        $this->assertTrue($this->stored($check->id)->check_attempt->isEmpty());
    }

    public function test_a_check_of_an_automation_that_was_deleted_meanwhile_ends_quietly(): void
    {
        $check = $this->dueCheck();
        $attempt = $this->attemptOf($check);
        $version = $this->stored($check->id)->edited_version;
        $job = new PerformCheck($check->id, $attempt, $version);

        $this->dispatch(new DeleteAutomationCommand($check->id));

        $this->app->instance(DeskCheckRunner::class, new DeskCheckRunner(
            fn (): CheckResultData => $this->fail('The command ran.'),
        ));

        $this->app->call([$job, 'handle']);
        $job->failed();

        $this->assertDatabaseEmpty('automations');
    }

    /**
     * Runs the job of the attempt, as its worker does.
     */
    private function perform(AutomationResource $check, string $attempt): void
    {
        $job = new PerformCheck($check->id, $attempt, $this->stored($check->id)->edited_version);

        $this->app->call([$job, 'handle']);
    }
}
