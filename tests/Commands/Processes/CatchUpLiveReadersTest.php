<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\CatchUpLiveReaders\CatchUpLiveReadersCommand;
use App\Processes\Enums\PositionPurpose;
use App\Processes\Models\ReaderPosition;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A part whose live read was missed, its last chunk too, is read to its end by the next catch-up scan, and a part
 * written long ago is left alone.
 */
#[TestsCommand(CatchUpLiveReadersCommand::class)]
final class CatchUpLiveReadersTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_part_whose_live_read_was_missed_is_read_to_its_end_by_the_scan(): void
    {
        $part = $this->normalRun(0, self::PASSED_OUTPUT);

        $this->journal->asSystem(new CatchUpLiveReadersCommand());

        $this->assertSame(['stdout' => strlen(self::PASSED_OUTPUT)], $this->livePositionOf($part->id)->checkpoint->offsets);
    }

    public function test_a_part_written_before_the_lookback_is_left_alone(): void
    {
        $part = $this->normalRun(0, self::PASSED_OUTPUT);
        $this->travel(11)->minutes();

        $this->journal->asSystem(new CatchUpLiveReadersCommand());

        $this->assertFalse(
            ReaderPosition::query()->where('part_run_id', $part->id)->where('purpose', PositionPurpose::Live->value)->exists(),
        );
    }

    private function livePositionOf(string $partId): ReaderPosition
    {
        return ReaderPosition::query()
            ->where('part_run_id', $partId)
            ->where('purpose', PositionPurpose::Live->value)
            ->sole();
    }
}
