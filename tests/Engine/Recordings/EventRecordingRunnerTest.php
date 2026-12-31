<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Recordings\Console\EventRecordingRunner;
use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\RecordedPrograms;
use App\Engine\Recordings\RecordingInstaller;
use App\Engine\Recordings\RecordingSwitch;
use App\Engine\Settings\AppEnvironment;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Journal\MemoryRecordedLines;
use Tests\Support\Journal\RecordedRun;

#[TestSubject(EventRecordingRunner::class)]
final class EventRecordingRunnerTest extends TestDomainTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Process::fake();

        $this->freezeSecond();

        $this->app->useStoragePath(sys_get_temp_dir().'/recordings-'.uniqid());

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory(storage_path()));
    }

    public function test_what_other_programs_do_in_its_time_stands_in_a_file_only_the_journal_reads(): void
    {
        $actor = $this->actor();

        $this->runIn('local');

        $isRecorded = false;

        $lines = new MemoryRecordedLines(function () use (&$isRecorded, $actor): void {
            if ($isRecorded) {
                return;
            }

            $isRecorded = true;

            // A program that was started anew since.
            $this->app->make(RecordingInstaller::class)->installRunning();
            $this->app->forgetScopedInstances();
            $this->app->make(CurrentActor::class)->actAs($actor);

            $this->dispatch(new StockBoxCommand('First'));
        });

        $this->app->instance(RecordedLines::class, $lines);

        $before = now();

        $this->artisan('journal:record-events', ['--minutes' => 2])
            ->expectsOutputToContain(storage_path('recordings'))
            ->assertSuccessful();

        [$file] = File::files(storage_path('recordings'));

        $written = array_column(RecordedRun::fromFile($file->getPathname())->lines, 'class', 'number');

        $this->assertSame([
            1 => StockBoxCommand::class,
            2 => BoxStocked::class,
        ], array_filter($written, static fn (string $class): bool => $class !== ListenEventCommand::class));
        $this->assertGreaterThanOrEqual(120, $before->diffInSeconds(now()));
        $this->assertSame(0600, $file->getPerms() & 0777);
        $this->assertSame('0700', File::chmod(storage_path('recordings')));
        $this->assertTrue($this->app->make(RecordingSwitch::class)->running()->isEmpty());

        Process::assertRanTimes('php artisan octane:reload', 2);
    }

    public function test_the_minutes_begin_once_every_program_records_and_nothing_from_before_is_kept(): void
    {
        $actor = $this->actor();

        $this->runIn('local');

        $programs = $this->app->make(RecordedPrograms::class);

        $programs->add('first');
        $programs->add('second');

        $waits = 0;
        $begun = now();

        $lines = new MemoryRecordedLines(function () use (&$waits, &$begun, $actor, $programs): void {
            $waits++;

            if ($waits === 1) {
                $this->app->make(RecordingInstaller::class)->installRunning();
                $this->app->forgetScopedInstances();
                $this->app->make(CurrentActor::class)->actAs($actor);
                $this->dispatch(new StockBoxCommand('Too early'));
            }

            if ($waits === 16) {
                $id = $this->app->make(RecordingSwitch::class)->running()->get()->id;

                $programs->add('first', $id);
                $programs->add('second', $id);

                $begun = now();
            }

            if ($waits === 20) {
                $this->dispatch(new StockBoxCommand('In time'));
            }
        });

        $this->app->instance(RecordedLines::class, $lines);

        $this->artisan('journal:record-events', ['--minutes' => 1])->assertSuccessful();

        [$file] = File::files(storage_path('recordings'));

        $labels = array_column(array_column(RecordedRun::fromFile($file->getPathname())->lines, 'values'), 'label');

        $this->assertSame(['In time', 'In time'], $labels);
        $this->assertGreaterThanOrEqual(60, $begun->diffInSeconds(now()));
    }

    public function test_a_program_that_does_not_come_back_is_named_and_holds_it_up_only_once(): void
    {
        $this->runIn('local');

        $programs = $this->app->make(RecordedPrograms::class);

        $programs->add('a worker that was killed');

        $this->app->instance(RecordedLines::class, new MemoryRecordedLines());

        $this->artisan('journal:record-events', ['--minutes' => 1])
            ->expectsOutputToContain('a worker that was killed')
            ->assertSuccessful();

        $this->assertSame([], $programs->all());
    }

    public function test_a_journal_in_use_is_refused_and_nothing_is_written(): void
    {
        $this->runIn('production');

        $this->artisan('journal:record-events')->assertFailed();

        $this->assertDirectoryDoesNotExist(storage_path('recordings'));

        Process::assertNothingRan();
    }

    public function test_a_second_recording_and_a_time_without_an_end_are_refused(): void
    {
        $this->runIn('local');

        $this->artisan('journal:record-events', ['--minutes' => 0])->assertFailed();
        $this->artisan('journal:record-events', ['--minutes' => 5000])->assertFailed();

        $this->app->make(RecordingSwitch::class)->start(10);

        $this->artisan('journal:record-events')->assertFailed();

        $this->assertDirectoryDoesNotExist(storage_path('recordings'));
    }

    private function runIn(string $environment): void
    {
        config(['app.env' => $environment]);

        $this->app->forgetInstance(AppEnvironment::class);
    }
}
