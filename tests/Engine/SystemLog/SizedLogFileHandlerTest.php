<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\SizedLogFileHandler;
use Illuminate\Filesystem\Filesystem;
use Monolog\Logger;
use Override;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(SizedLogFileHandler::class)]
final class SizedLogFileHandlerTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/sized-log');

        new Filesystem()->ensureDirectoryExists($this->folder);
        new Filesystem()->cleanDirectory($this->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_an_entry_goes_in_the_file_of_its_day(): void
    {
        $this->logger(sizeLimit: 10_000)->info('hello');

        $this->assertStringContainsString('hello', $this->contentsOfToday());
    }

    public function test_a_full_file_starts_over_and_takes_the_next_entry(): void
    {
        $logger = $this->logger(sizeLimit: 200);

        $logger->info(str_repeat('a', 300));
        $logger->info('after');

        $this->assertStringNotContainsString('aaa', $this->contentsOfToday());
        $this->assertStringContainsString('after', $this->contentsOfToday());
    }

    public function test_a_file_that_fills_keeps_its_newest_entries_and_the_one_that_filled_it(): void
    {
        $logger = $this->logger(sizeLimit: 600);

        foreach (range(1, 12) as $number) {
            $logger->info("entry-{$number}");
        }

        $contents = $this->contentsOfToday();

        $this->assertLessThan(600, strlen($contents));
        $this->assertStringContainsString('entry-12', $contents);
        $this->assertStringNotContainsString('entry-1 ', $contents);
        $this->assertStringStartsWith('[', $contents);
    }

    public function test_another_process_writes_on_in_a_file_that_started_over(): void
    {
        $other = $this->logger(sizeLimit: 10_000);
        $other->info('before');

        $this->logger(sizeLimit: 200)->info(str_repeat('a', 300));
        $other->info('after');

        $this->assertStringStartsWith('[', $this->contentsOfToday());
        $this->assertStringContainsString('after', $this->contentsOfToday());
    }

    public function test_only_the_files_of_the_last_days_stay(): void
    {
        foreach (['2026-01-01', '2026-01-02', '2026-01-03'] as $day) {
            touch("{$this->folder}/test-{$day}.log");
        }

        $logger = $this->logger(sizeLimit: 10_000);

        $logger->info('hello');
        $logger->close();

        $kept = array_map(basename(...), glob("{$this->folder}/*.log") ?: []);

        $this->assertSame(['test-2026-01-03.log', 'test-'.date('Y-m-d').'.log'], $kept);
    }

    /**
     * A logger that writes in the test's folder and keeps two days.
     */
    private function logger(int $sizeLimit): Logger
    {
        return new Logger('test', [new SizedLogFileHandler("{$this->folder}/test.log", 2, $sizeLimit)]);
    }

    /**
     * What the file of today holds.
     */
    private function contentsOfToday(): string
    {
        return (string) file_get_contents("{$this->folder}/test-".date('Y-m-d').'.log');
    }
}
