<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Bus\UnrecordedMessages;
use App\Engine\Recordings\RecordedEvents;
use App\Engine\Recordings\RecordingInstaller;
use App\Engine\Recordings\RecordingSwitch;
use App\Engine\Recordings\RunningRecorder;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Utils;
use App\Engine\Utils\Contracts\SharedValues;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Redis\Factory;
use Tests\Engine\Fixtures\StockTwoBoxesCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\ArraySharedValues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\RestartingRedis;

#[TestSubject(RecordingInstaller::class)]
final class RecordingInstallerTest extends TestDomainTestCase
{
    public function test_a_program_that_starts_during_a_recording_takes_part_in_it(): void
    {
        $this->runIn('local');
        $this->app->make(RecordingSwitch::class)->start(10);

        $this->app->make(RecordingInstaller::class)->installRunning();

        $this->assertInstanceOf(RecordedEvents::class, $this->app->make(Dispatcher::class));
        $this->assertInstanceOf(RunningRecorder::class, $this->app->make(MessageRecorder::class));
    }

    public function test_without_a_recording_a_program_looks_once_and_commands_and_events_do_nothing_for_it(): void
    {
        $this->actor();
        $this->runIn('local');

        $events = $this->app->make(Dispatcher::class);
        $values = $this->app->make(ArraySharedValues::class);
        $before = $values->requests;

        $this->app->make(RecordingInstaller::class)->installRunning();
        $this->dispatch(new StockTwoBoxesCommand());

        $this->assertSame($before + 1, $values->requests);
        $this->assertSame($events, $this->app->make(Dispatcher::class));
        $this->assertInstanceOf(UnrecordedMessages::class, $this->app->make(MessageRecorder::class));
    }

    public function test_a_journal_in_use_never_looks_for_a_recording(): void
    {
        $this->runIn('production');
        $this->app->make(RecordingSwitch::class)->start(10);

        $values = $this->app->make(ArraySharedValues::class);
        $before = $values->requests;

        $this->app->make(RecordingInstaller::class)->installRunning();

        $this->assertSame($before, $values->requests);
        $this->assertNotInstanceOf(RecordedEvents::class, $this->app->make(Dispatcher::class));
    }

    public function test_a_recording_whose_time_is_over_is_none(): void
    {
        $this->runIn('local');
        $this->app->make(RecordingSwitch::class)->start(10);

        $this->travel(11)->minutes();

        $this->app->make(RecordingInstaller::class)->installRunning();

        $this->assertNotInstanceOf(RecordedEvents::class, $this->app->make(Dispatcher::class));
    }

    public function test_a_program_starts_without_a_redis(): void
    {
        $this->runIn('local');
        $this->app->instance(Factory::class, new RestartingRedis());
        $this->app->bind(SharedValues::class, Utils\SharedValues::class);

        $this->app->make(RecordingInstaller::class)->installRunning();

        $this->assertNotInstanceOf(RecordedEvents::class, $this->app->make(Dispatcher::class));
    }

    private function runIn(string $environment): void
    {
        config(['app.env' => $environment]);

        // The journal's own list of shared values, which every program reads.
        $this->app->bind(SharedValues::class, ArraySharedValues::class);
        $this->app->forgetInstance(AppEnvironment::class);
    }
}
