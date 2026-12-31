<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Illuminate\Filesystem\Filesystem;
use Tests\Support\AffectedTests\AffectedTestPicker;
use Tests\Support\AffectedTests\CodeReading;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\CountedRedisConnection;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\ScanCache;

/**
 * However many files the code has, picking tests from a store that holds their facts sends as many requests.
 */
#[TestSubject(CodeReading::class)]
final class CodeReadingTest extends EngineTestCase
{
    /**
     * The most requests one picking sends to a store that holds everything.
     */
    private const int MOST_REQUESTS = 1;

    public function test_ten_times_the_files_take_no_more_requests(): void
    {
        if (! FactCache::isShared()) {
            $this->markTestSkipped('Nothing is asked without a store.');
        }

        $few = $this->warmRequestsFor(40);
        $many = $this->warmRequestsFor(400);

        $this->assertSame($few, $many);
        $this->assertLessThanOrEqual(self::MOST_REQUESTS, $many);
    }

    /**
     * The requests that picking tests from so many files sends once the store holds their facts.
     */
    private function warmRequestsFor(int $count): int
    {
        // Always the same folder and code, so each run finds the facts of the one before it.
        $root = sys_get_temp_dir()."/code-reading-{$count}";
        $files = new Filesystem();

        $files->ensureDirectoryExists("{$root}/app");

        foreach (range(1, $count) as $number) {
            $files->put("{$root}/app/Part{$number}.php", "<?php namespace App; final class Part{$number} {}");
        }

        try {
            $this->pickFrom($root);

            $before = CountedRedisConnection::requestCount();
            $parsed = ScanCache::parsedFiles();

            $this->pickFrom($root);

            $this->assertSame($parsed, ScanCache::parsedFiles());

            return CountedRedisConnection::requestCount() - $before;
        } finally {
            $files->deleteDirectory($root);
            ScanCache::forget();
        }
    }

    private function pickFrom(string $root): void
    {
        ScanCache::forget();

        new AffectedTestPicker($root)->for(['app/Part1.php']);
    }
}
