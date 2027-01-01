<?php

declare(strict_types=1);

namespace Tests\Install;

use Domain\Artifacts\Support\PlayRules;
use Domain\Artifacts\Support\PublicStillRules;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Has whoever changes a writer of public copies say whether older copies are still safe to show or play.
 */
#[TestSubject(ReleaseRules::class)]
final class ReleaseWritersTest extends EngineTestCase
{
    /**
     * One line for each writer there was: its number, safe or raise, and why; "play" stands before that of a playing file.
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

    public function test_the_list_holds_the_writer_of_playing_files_of_now(): void
    {
        $files = new Filesystem();
        $stills = new StillRules($files, record: __DIR__.'/no-recorded-number');
        $number = new PlayRules($stills, $files)->number();
        $lines = $this->playLines();

        $this->assertStringStartsWith(
            "play {$number} ",
            $lines[count($lines) - 1],
            'The writer of playing files changed. Could an older playing file do something this writer stops? Add a '
                ."line to release-writers.txt: play {$number}, then raise (and raise OLDEST_SAFE_PLAY) or safe, then why.",
        );
    }

    public function test_the_oldest_safe_playing_file_counts_each_raise(): void
    {
        $lines = $this->playLines();
        $raises = preg_grep('/^play [0-9a-f]{64} raise \S/', $lines);

        $this->assertSame($lines, array_values(preg_grep('/^play [0-9a-f]{64} (safe|raise) \S/', $lines)));
        $this->assertSame(1 + count($raises), ReleaseRules::OLDEST_SAFE_PLAY);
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
        return new Filesystem()->lines(base_path(self::LIST))->filter()
            ->reject(static fn (string $line): bool => str_starts_with($line, 'play '))->values()->all();
    }

    /**
     * @return list<string>
     */
    private function playLines(): array
    {
        return new Filesystem()->lines(base_path(self::LIST))
            ->filter(static fn (string $line): bool => str_starts_with($line, 'play '))->values()->all();
    }
}
