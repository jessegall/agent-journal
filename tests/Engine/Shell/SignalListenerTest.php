<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Signals\SignalListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Redis;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The listener against a real Redis, with the users the signals Redis is started with.
 */
#[TestSubject(SignalListener::class)]
final class SignalListenerTest extends EngineTestCase
{
    private Redis $redis;

    /**
     * The list of this test alone, as tests that run beside it share the Redis.
     */
    private string $stream;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $host = config('database.redis.default.host');
        $port = (int) config('database.redis.default.port');
        $password = Str::random();
        $user = 'journal-'.Str::random(8);
        $file = sys_get_temp_dir().'/signals-password-'.Str::random(8);

        $this->stream = 'signals-'.Str::random(8);
        $this->redis = new Redis();

        $this->redis->connect($host, $port);

        $rights = ["~{$this->stream}", '-@all', '+xread', '+xdel'];

        $this->redis->rawCommand('ACL', 'SETUSER', $user, 'on', ">{$password}", ...$rights);

        File::put($file, $password);

        config([
            'journal.signals.host' => $host,
            'journal.signals.port' => $port,
            'journal.signals.user' => $user,
            'journal.signals.password_file' => $file,
            'journal.signals.stream' => $this->stream,
        ]);

        $this->beforeApplicationDestroyed(function () use ($file, $user): void {
            $this->redis->del($this->stream);

            $this->redis->rawCommand('ACL', 'DELUSER', $user);

            File::delete($file);
        });
    }

    public function test_signals_sent_while_it_was_off_are_recorded_and_those_it_may_not_or_cannot_read_are_left_out(): void
    {
        $actorId = $this->actor()->actorId();

        $this->app->make(ShellSegmentCache::class)->registerProcess($actorId, 'process_1', 'npm', 'process-token');

        $this->recordEvents();

        $this->addSignal('wrong', 'stopped', exitCode: 1);
        $this->addSignal('process-token', 'exploded', exitCode: 2);

        $this->listen();

        $this->assertNotRaised(ShellSegmentStopped::class);

        $this->addSignal('process-token', 'stopped', exitCode: 3);

        $this->listen();

        $this->assertRaised(ShellSegmentStopped::class, static fn (ShellSegmentStopped $event): bool => $event->exitCode === 3);
        $this->assertSame(0, $this->redis->xLen($this->stream));
    }

    public function test_the_report_of_a_line_is_recorded_only_when_its_token_may_speak_for_its_segments(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf('line-token'),
            StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
        $this->app->make(ShellSegmentCache::class)
            ->register($actorId, 'toolu_1', [WrappedSegmentData::from(['id' => 'segment_1', 'text' => 'make'])], false);

        $this->recordEvents();

        $report = '{"runs":[{"segment":"segment_1","startedAt":1798035452.001001,"stoppedAt":1798035452.001002,"exitCode":3}]}';

        $this->redis->xAdd($this->stream, '*', ['token' => 'wrong', 'report' => $report]);
        $this->listen();
        $this->assertNotRaised(LineSegmentsStopped::class);

        $this->redis->xAdd($this->stream, '*', ['token' => 'line-token', 'report' => $report]);
        $this->listen();
        $this->assertRaised(
            LineSegmentsStopped::class,
            static fn (LineSegmentsStopped $event): bool => $event->exitCodes === ['segment_1' => 3],
        );
    }

    public function test_the_service_ends_after_a_restart_of_the_workers_and_leaves_no_signal_behind(): void
    {
        $actorId = $this->actor()->actorId();

        $this->app->make(ShellSegmentCache::class)->registerProcess($actorId, 'process_1', 'npm', 'process-token');

        // One round reads a hundred, so the signal that restarts the workers comes in the second.
        foreach (range(1, 100) as $number) {
            $this->addSignal('wrong', 'stopped', exitCode: $number);
        }

        $this->addSignal('process-token', 'stopped', exitCode: 3);

        Event::listen(ShellSegmentStopped::class, fn () => $this->artisan('queue:restart')->run());

        $this->artisan('journal:listen-signals')->assertSuccessful();

        $this->assertSame(0, $this->redis->xLen($this->stream));
    }

    public function test_the_service_that_listens_reaches_the_containers_of_agents_and_what_their_commands_printed(): void
    {
        $volumes = Yaml::parseFile(base_path('compose.yaml'))['services']['signal-listener']['volumes'];

        $this->assertContains('agent-docker-socket:/run/agent-docker', $volumes);
        $this->assertContains('driver-stdio-data:/srv/journal/driver-stdio:ro', $volumes);
    }

    /**
     * Adds a signal of the process, as the command executor does.
     */
    private function addSignal(string $token, string $signal, int $exitCode): void
    {
        $this->redis->xAdd($this->stream, '*', [
            'token' => $token,
            'segment' => 'process_1',
            'signal' => $signal,
            'exitCode' => (string) $exitCode,
        ]);
    }

    /**
     * Listens for one round.
     */
    private function listen(): void
    {
        $listener = $this->app->make(SignalListener::class);

        $listener->connect();

        $listener->listen();
    }
}
