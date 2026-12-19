<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Signals\SignalListener;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Redis;

/**
 * The listener against a real Redis, with the users the signals Redis is started with.
 */
#[EngineTest(SignalListener::class)]
final class SignalListenerTest extends EngineTestCase
{
    private Redis $redis;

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
        $file = sys_get_temp_dir().'/signals-password-'.Str::random(8);

        $this->redis = new Redis();

        $this->redis->connect($host, $port);

        $this->redis->rawCommand('ACL', 'SETUSER', 'journal', 'on', ">{$password}", '~signals', '-@all', '+xread', '+xdel');

        File::put($file, $password);

        config([
            'journal.signals.host' => $host,
            'journal.signals.port' => $port,
            'journal.signals.password_file' => $file,
        ]);

        $this->beforeApplicationDestroyed(function () use ($file): void {
            $this->redis->del('signals');

            $this->redis->rawCommand('ACL', 'DELUSER', 'journal');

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
        $this->assertSame(0, $this->redis->xLen('signals'));
    }

    /**
     * Adds a signal of the process, as the command executor does.
     */
    private function addSignal(string $token, string $signal, int $exitCode): void
    {
        $this->redis->xAdd('signals', '*', [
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
