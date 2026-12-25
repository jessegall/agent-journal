<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Jobs;

use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Jobs\StartDueChecks;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(StartDueChecks::class)]
final class StartDueChecksTest extends EngineTestCase
{
    use MakesAutomations;

    /**
     * The longest an image may take to build, in seconds.
     */
    private const int BUILD_SECONDS = 1800;

    public function test_a_scheduled_check_fires_once_until_a_pass_and_keeps_the_output(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $check = $this->automationOn($this->trigger(5), '{output}');

        $this->travel(4)->minutes();

        $this->tick();

        Queue::assertNothingPushed();

        $this->travel(1)->minutes();

        $this->tick();
        $this->tick();

        Queue::assertPushed(PerformCheck::class, 1);

        $this->finish($check, CheckResultData::exited(1, str_repeat('x', 4100)."\nfailed"));

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['text' => str_repeat('x', 3993)."\nfailed\nExit code 1"]);

        $this->travel(5)->minutes();
        $this->tick();
        $this->finish($check, CheckResultData::exited(127, 'missing file'));

        $this->assertSame(CheckStatus::CouldNotRun, $this->stored($check->id)->check_state->get()->result->status);
        $this->assertDatabaseCount('notifications', 1);

        $this->travel(5)->minutes();
        $this->tick();
        $this->finish($check, CheckResultData::exited(0, 'passed'));

        $this->travel(5)->minutes();
        $this->tick();
        $this->finish($check, CheckResultData::exited(1, 'failed again'));

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['text' => "failed again\nExit code 1"]);
    }

    public function test_manual_check_waits_for_an_unreachable_machine_and_does_not_count_as_failed(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $check = $this->automationOn($this->trigger(0));

        $this->travel(1)->hour();

        $this->tick();

        Queue::assertNothingPushed();

        $run = new RunCheckCommand($check->id, $check->version);

        $this->dispatch($run);
        $this->dispatch($run);

        Queue::assertPushed(PerformCheck::class, 1);

        $this->finish($check, new CheckResultData(CheckStatus::Waiting));

        $this->assertDatabaseCount('automation_runs', 0);
        $this->assertFalse($this->stored($check->id)->check_state->get()->wasFailing);

        $this->travel(1)->minute();
        $this->tick();

        Queue::assertPushed(PerformCheck::class, 2);
    }

    public function test_only_someone_allowed_to_run_commands_in_the_project_can_save_a_check(): void
    {
        $this->actor();

        $trigger = $this->trigger(5);
        $other = $this->actor();

        $this->assertThrows(
            fn () => $this->asActor($other, fn () => $this->automationOn($trigger)),
            ValidationException::class,
        );
    }

    public function test_a_manual_failure_fires_while_paused_and_leaves_the_schedule_paused(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $check = $this->automationOn($this->trigger(5));
        $switch = SwitchAutomationData::new(false, $check->version);
        $paused = $this->dispatch(new SwitchAutomationCommand($check->id, $switch));

        $this->dispatch(new RunCheckCommand($check->id, $paused->version));

        $stored = $this->stored($check->id);
        $attempt = $stored->check_attempt->get();
        $result = CheckResultData::exited(1, 'failed by hand');

        $this->dispatch(new FinishCheckCommand($check->id, $attempt, $stored->edited_version, $result, manual: true));

        $this->assertDatabaseCount('notifications', 1);

        $keep = $this->stored($check->id);

        $this->assertSame(AutomationStatus::Off, $keep->status);
        $this->assertTrue($keep->check_at->isEmpty());
    }

    public function test_a_check_that_fails_without_a_word_still_says_how_it_ended(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $check = $this->automationOn($this->trigger(5), '{output}');

        $this->travel(5)->minutes();
        $this->tick();

        $this->finish($check, CheckResultData::exited(255, ''));

        $this->assertDatabaseHas('notifications', ['text' => 'Exit code 255']);
        $this->assertSame(255, $this->stored($check->id)->check_state->get()->result->exitCode->get());
    }

    public function test_a_check_run_by_hand_waits_for_no_hour_and_leaves_the_limit_as_it_is(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $check = $this->automationOn($this->trigger(5), '{output}', Limit::Hourly);

        $this->travel(5)->minutes();
        $this->tick();
        $this->finish($check, CheckResultData::exited(1, 'on time'));

        $limitedSince = (string) $this->stored($check->id)->last_run_at->get();

        $this->dispatch(new RunCheckCommand($check->id, $this->stored($check->id)->version));
        $this->finish($check, CheckResultData::exited(1, 'by hand'), byHand: true);

        $this->assertDatabaseHas('notifications', ['text' => "by hand\nExit code 1"]);
        $this->assertSame($limitedSince, (string) $this->stored($check->id)->last_run_at->get());
    }

    public function test_a_check_whose_job_failed_for_good_says_that_it_could_not_start(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $check = $this->automationOn($this->trigger(0));

        $this->dispatch(new RunCheckCommand($check->id, $check->version));

        $attempt = $this->stored($check->id)->check_attempt->get();

        new PerformCheck($check->id, $attempt, $check->version)->failed();

        $stored = $this->stored($check->id);

        $this->assertTrue($stored->check_attempt->isEmpty());
        $this->assertSame(CheckStatus::CouldNotRun, $stored->check_state->get()->result->status);
        $this->assertSame('Command could not start', $stored->check_state->get()->result->reason);
    }

    public function test_building_the_image_of_a_check_fits_in_the_time_of_its_job_and_its_locks_outlast_it(): void
    {
        $job = new PerformCheck('automation', 'attempt', 1);
        $lock = $job->middleware()[0];

        $this->assertTrue(Reflector::of(PerformCheck::class)->hasAttribute(FailOnTimeout::class));
        $this->assertGreaterThan(self::BUILD_SECONDS, $job->timeout);
        $this->assertGreaterThan($job->timeout, $lock->expiresAfter);
        $this->assertGreaterThan($job->timeout, $job->uniqueFor);
        $this->assertGreaterThan($lock->expiresAfter, BoundedCheck::RESERVATION_SECONDS_LIMIT);
        $this->assertGreaterThan($job->timeout, config('queue.connections.long.retry_after'));
    }

    /**
     * The trigger of a shell check in a project owned by the acting user.
     */
    private function trigger(int $interval): CheckTriggerData
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Release')));
        $target = RecordReference::to(Project::class, $project->id);

        return new CheckTriggerData($target->toText(), 'npm test', $interval);
    }

    /**
     * Delivers the outcome of the reserved attempt without executing an external command.
     */
    private function finish(AutomationResource $check, CheckResultData $result, bool $byHand = false): void
    {
        $stored = $this->stored($check->id);
        $attempt = $stored->check_attempt->get();

        $this->dispatch(new FinishCheckCommand($check->id, $attempt, $stored->edited_version, $result, $byHand));
    }

    /**
     * Starts the checks that are due on the controlled clock.
     */
    private function tick(): void
    {
        $this->app->call([new StartDueChecks(), 'handle']);
    }
}
