<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Sharing\ReaderRules;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Has whoever changes the writer of shared pages say whether older pages are still safe to show.
 */
#[TestSubject(ReaderRules::class)]
final class ReaderWritersTest extends EngineTestCase
{
    /**
     * One line for each writer there was: its number, safe or raise, and why.
     */
    private const string LIST = 'tests/Install/reader-writers.txt';

    public function test_the_list_ends_with_the_writer_of_now(): void
    {
        $number = new ReaderRules(new Filesystem())->number();
        $lines = $this->lines();

        $this->assertStringStartsWith(
            "{$number} ",
            $lines[count($lines) - 1],
            'The writer changed. Could an older page show or hold something this writer leaves out? Add a line to '
                ."reader-writers.txt: {$number}, then raise (and raise OLDEST_SAFE_COPY) or safe, then why.",
        );
    }

    public function test_the_oldest_safe_copy_counts_each_raise(): void
    {
        $lines = $this->lines();
        $raises = preg_grep('/^[0-9a-f]{64} raise \S/', $lines);

        $this->assertSame($lines, array_values(preg_grep('/^[0-9a-f]{64} (safe|raise) \S/', $lines)));
        $this->assertSame(1 + count($raises), ReaderRules::OLDEST_SAFE_COPY);
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        return new Filesystem()->lines(base_path(self::LIST))->filter()->values()->all();
    }
}
