<?php

declare(strict_types=1);

namespace App\Processes\Repositories\Support;

use App\Processes\Dtos\PartActivity;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputRecorder;
use App\Processes\StoredOutput;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Factory;

/**
 * The generic view of every part of a run, ordinary or check, normal or evidence: built from the part's lifecycle and its newest committed chunk only. It is no reader: it makes no assessment
 * and never claims a result, and a draining part shows finalizing however far its reader got.
 */
final readonly class ActivityProjection
{
    public function __construct(private Factory $disks, private StoredOutput $output) {}

    /**
     * @return list<PartActivity>
     */
    public function ofRun(ProcessRun $run): array
    {
        $parts = $run->parts()->bySyntaxNodeThenAttempt()->limit(ProcessRun::PART_LIMIT)->get();

        return array_values($parts->map(fn (PartRun $part) => $this->ofPart($part))->all());
    }

    public function ofPart(PartRun $part): PartActivity
    {
        $newest = OutputChunk::query()->ofPartRun($part->id)->byOffsetDescending()->first();
        $started = $part->started_at ?? $part->created_at;
        $until = $part->ended_at ?? CarbonImmutable::now();

        $lifecycle = $this->lifecycleOf($part->lifecycle);

        $elapsedSeconds = $this->elapsedSeconds($started, $until);
        $lastActivityAt = $newest === null ? '' : $newest->captured_at->toIso8601String();
        $latestLine = $this->latestLine($newest);

        return new PartActivity(
            $part->id,
            $part->operation,
            $lifecycle,
            $elapsedSeconds,
            $part->stream_offsets,
            $lastActivityAt,
            $latestLine,
        );
    }

    private function lifecycleOf(LifecycleStatus $status): string
    {
        if ($status === LifecycleStatus::Draining) {
            return 'finalizing';
        }

        return $status->value;
    }

    private function latestLineOf(OutputChunk $chunk): string
    {
        $bytes = (string) $this->disks->disk(OutputRecorder::DISK)->get($chunk->storage_path);
        $lines = array_values(array_filter(explode("\n", $bytes), fn (string $line) => trim($line) !== ''));

        if ($lines === []) {
            return '';
        }

        return $this->output->preview($lines[array_key_last($lines)]);
    }

    private function elapsedSeconds(CarbonImmutable|null $started, CarbonImmutable $until): int
    {
        if ($started === null) {
            return 0;
        }

        return (int) abs($until->diffInSeconds($started));
    }

    private function latestLine(OutputChunk|null $newest): string|null
    {
        if ($newest === null) {
            return null;
        }

        return $this->latestLineOf($newest);
    }
}
