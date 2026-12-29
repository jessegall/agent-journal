<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\SizedLogFileHandler;
use Illuminate\Filesystem\Filesystem;
use Monolog\Logger;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Storage\TestStorage;

#[TestSubject(SizedLogFileHandler::class)]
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

        // A folder of this test alone, as tests run side by side.
        $this->folder = base_path(TestStorage::temporaryFile('sized-log', 'folder'));

        new Filesystem()->ensureDirectoryExists($this->folder);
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
        $this->logger(totalSizeLimit: 20_000)->info('hello');

        $this->assertStringContainsString('hello', $this->contentsOfToday());
    }

    public function test_a_full_file_starts_over_and_takes_the_next_entry(): void
    {
        $logger = $this->logger(totalSizeLimit: 400);

        $logger->info(str_repeat('a', 300));
        $logger->info('after');

        $this->assertStringNotContainsString('aaa', $this->contentsOfToday());
        $this->assertStringContainsString('after', $this->contentsOfToday());
    }

    public function test_a_file_that_fills_keeps_its_newest_entries_and_the_one_that_filled_it(): void
    {
        $logger = $this->logger(totalSizeLimit: 1200);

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
        $other = $this->logger(totalSizeLimit: 20_000);
        $other->info('before');

        $this->logger(totalSizeLimit: 400)->info(str_repeat('a', 300));
        $other->info('after');

        $this->assertStringStartsWith('[', $this->contentsOfToday());
        $this->assertStringContainsString('after', $this->contentsOfToday());
    }

    public function test_the_oldest_files_go_once_all_together_pass_the_size(): void
    {
        foreach (['2026-01-01', '2026-01-02', '2026-01-03'] as $day) {
            file_put_contents("{$this->folder}/test-{$day}.log", str_repeat('a', 400));
        }

        file_put_contents("{$this->folder}/test-other-2026-01-01.log", str_repeat('a', 400));

        $this->logger(totalSizeLimit: 2_000)->info('hello');

        $kept = array_map(basename(...), glob("{$this->folder}/*.log") ?: []);

        $this->assertEqualsCanonicalizing([
            'test-2026-01-02.log',
            'test-2026-01-03.log',
            'test-'.date('Y-m-d').'.log',
            'test-other-2026-01-01.log',
        ], $kept);
    }

    public function test_a_file_of_long_ago_stays_while_all_together_fit(): void
    {
        file_put_contents("{$this->folder}/test-2020-01-01.log", 'old');

        $this->logger(totalSizeLimit: 2_000)->info('hello');

        $this->assertFileExists("{$this->folder}/test-2020-01-01.log");
    }

    /**
     * A logger that writes in the test's folder and keeps its files under the size.
     */
    private function logger(int $totalSizeLimit): Logger
    {
        return new Logger('test', [new SizedLogFileHandler("{$this->folder}/test.log", $totalSizeLimit)]);
    }

    /**
     * What the file of today holds.
     */
    private function contentsOfToday(): string
    {
        return (string) file_get_contents("{$this->folder}/test-".date('Y-m-d').'.log');
    }
}
