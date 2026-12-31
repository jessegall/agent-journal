<?php

declare(strict_types=1);

namespace Tests\Install;

use Domain\Artifacts\Support\PublicStillRules;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Has whoever changes the writer of public copies say whether older copies are still safe to show.
 */
#[TestSubject(ReleaseRules::class)]
final class ReleaseWritersTest extends EngineTestCase
{
    /**
     * One line for each writer there was: its number, safe or raise, and why.
     */
    private const string LIST = 'domain/Artifacts/tests/release-writers.txt';

    public function test_the_list_ends_with_the_writer_of_now(): void
    {
        $files = new Filesystem();
        // Worked out from the files, as a number recorded at an earlier build says nothing of them.
        $stills = new StillRules($files, record: __DIR__.'/no-recorded-number');
        $number = new ReleaseRules($stills, new PublicStillRules($files))->number();
        $lines = $this->lines();

        $this->assertStringStartsWith(
            "{$number} ",
            $lines[count($lines) - 1],
            'The writer changed. Could an older copy show or hold something this writer leaves out? Add a line to '
                ."release-writers.txt: {$number}, then raise (and raise OLDEST_SAFE_COPY) or safe, then why.",
        );
    }

    public function test_the_oldest_safe_copy_counts_each_raise(): void
    {
        $lines = $this->lines();
        $raises = preg_grep('/^[0-9a-f]{64} raise \S/', $lines);

        $this->assertSame($lines, array_values(preg_grep('/^[0-9a-f]{64} (safe|raise) \S/', $lines)));
        $this->assertSame(1 + count($raises), ReleaseRules::OLDEST_SAFE_COPY);
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        return new Filesystem()->lines(base_path(self::LIST))->filter()->values()->all();
    }
}
