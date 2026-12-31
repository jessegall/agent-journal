<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The program that waits for the jobs of some lines, run as its container runs it, with a worker of the test.
 */
#[TestSubject('.docker/app/watch-line.php')]
final class WatchLineProgramTest extends EngineTestCase
{
    /**
     * The most kilobytes it may hold while its lines are quiet, its own and shared together: a number that only gets smaller.
     */
    private const int MOST_KILOBYTES = 12_000;

    private string $prefix;

    private string $folder;

    /**
     * The pipe the workers write their events in.
     *
     * @var resource
     */
    private $events;

    /**
     * @var list<Process>
     */
    private array $watchers = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->prefix = 'watch-line-'.Str::lower((string) Str::ulid()).'-';
        $this->folder = sys_get_temp_dir().'/'.$this->prefix;

        File::makeDirectory($this->folder);
        posix_mkfifo("{$this->folder}/events", 0600);

        // Open for both, so neither side waits until the other opens it.
        $this->events = fopen("{$this->folder}/events", 'r+');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::put("{$this->folder}/work-goes-on", '');

        foreach ($this->watchers as $watcher) {
            $watcher->stop(0);
        }

        fclose($this->events);
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_watcher_of_two_lines_holds_little_memory(): void
    {
        $watcher = $this->watch();

        // Its first worker says that it has all it needs in memory.
        $this->announceJob('long');
        $this->assertNext('started long');

        $status = File::get("/proc/{$watcher->getPid()}/status");
        $own = (int) Str::match('/RssAnon:\s+(\d+)/', $status);
        $shared = (int) Str::match('/RssShmem:\s+(\d+)/', $status);

        $this->assertGreaterThan(0, $own);
        $this->assertLessThan(self::MOST_KILOBYTES, $own + $shared);
        $this->assertFileExists("{$this->folder}/heartbeat");
    }

    public function test_each_job_starts_one_worker_although_two_containers_watch_its_line(): void
    {
        $this->watch();
        $this->watch();

        $this->announceJob('long');
        $this->assertNext('started long');

        // The container that has a worker takes no second one, so the other container was watching too.
        $this->announceJob('long');
        $this->assertNext('started long');

        $this->assertSame(['started long', 'started long'], $this->startsUntilTheEnd());
    }

    public function test_the_first_read_of_a_file_starts_one_worker_while_a_long_job_runs(): void
    {
        $this->watch();

        $this->announceJob('long');
        $this->assertNext('started long');

        $this->announceJob('files');
        $this->assertNext('started files');

        $this->assertSame(['started long', 'started files'], $this->startsUntilTheEnd());
    }

    public function test_a_line_gets_a_second_worker_for_a_second_job_and_never_a_third(): void
    {
        $this->watch();

        foreach (range(1, 5) as $ignored) {
            $this->client()->rawCommand('RPUSH', "{$this->prefix}queues:files", '{}');
        }

        $this->announceJob('files');
        $this->assertNext('started files');
        $this->assertNext('started files');

        // It looks at the waiting files before it takes this job, so a third worker for them would come first.
        $this->announceJob('long');
        $this->assertNext('started long');

        $this->client()->rawCommand('DEL', "{$this->prefix}queues:files");
    }

    public function test_a_watcher_that_is_stopped_lets_its_worker_end_the_job(): void
    {
        $watcher = $this->watch();

        $this->announceJob('long');
        $this->assertNext('started long');

        $watcher->signal(SIGTERM);

        $this->assertNext('told-to-stop');
        $this->assertTrue($watcher->isRunning());

        File::put("{$this->folder}/work-goes-on", '');

        $this->assertSame(0, $watcher->wait());
        $this->assertNext('finished');
    }

    /**
     * Starts a program that watches the lines for long work and for files.
     */
    private function watch(): Process
    {
        $server = config('database.redis.default');

        $watcher = new Process(
            [PHP_BINARY, '-d', 'opcache.enable_cli=0', '.docker/app/watch-line.php', 'long', 'files'],
            base_path(),
            [
                'PATH' => base_path('tests/Fixtures/WatchLine').':'.getenv('PATH'),
                'JOURNAL_WORKER_HEARTBEAT' => "{$this->folder}/heartbeat",
                'TEST_FOLDER' => $this->folder,
                'TEST_PREFIX' => $this->prefix,
                'TEST_HOST' => (string) $server['host'],
                'TEST_PORT' => (string) $server['port'],
                'TEST_PASSWORD' => (string) $server['password'],
                'TEST_DATABASE' => (string) $server['database'],
            ],
        );

        $watcher->start();

        $this->watchers[] = $watcher;

        return $watcher;
    }

    /**
     * Announces a job as Laravel does when it puts one in the line.
     */
    private function announceJob(string $queue): void
    {
        $this->client()->rawCommand('RPUSH', "{$this->prefix}queues:{$queue}:notify", '1');
    }

    /**
     * The connection to Redis itself, which adds no prefix to a key.
     */
    private function client(): \Redis
    {
        return Redis::connection()->client();
    }

    /**
     * Reads the next event of a worker, and shows what the watchers printed when none comes.
     */
    private function assertNext(string $event): void
    {
        $read = [$this->events];
        $none = null;

        $this->assertSame(1, stream_select($read, $none, $none, 10), $this->printed());
        $this->assertSame($event, trim(fgets($this->events)));
    }

    /**
     * Lets the work end, stops the watchers and gives the workers they ever started.
     *
     * @return list<string>
     */
    private function startsUntilTheEnd(): array
    {
        File::put("{$this->folder}/work-goes-on", '');

        foreach ($this->watchers as $watcher) {
            $watcher->signal(SIGTERM);
            $watcher->wait();
        }

        return File::lines("{$this->folder}/log")
            ->filter(static fn (string $line): bool => str_starts_with($line, 'started'))
            ->values()
            ->all();
    }

    /**
     * All that the watchers printed.
     */
    private function printed(): string
    {
        $printed = '';

        foreach ($this->watchers as $watcher) {
            $printed .= $watcher->getOutput().$watcher->getErrorOutput();
        }

        return $printed;
    }
}
