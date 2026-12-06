<?php

declare(strict_types=1);

namespace App\Http\Processes;

use App\Processes\Dtos\SegmentActivity;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputRecorder;
use App\Processes\StoredOutput;
use App\Resolvers\Processes\OutputChunkResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Factory;

/**
 * The generic view of every segment of a run, ordinary or check, normal or evidence: built from the segment's lifecycle and its newest committed chunk only. It is no reader: it makes no assessment
 * and never claims a result, and a draining segment shows finalizing however far its reader got.
 */
final readonly class ActivityProjection
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private OutputChunkResolver $chunk,

        // ----------[ Dependencies ]----------

        private Factory $disks,
        private StoredOutput $output,

    ) {}

    /**
     * @return list<SegmentActivity>
     */
    public function ofRun(ProcessRun $run): array
    {
        $segments = $run->segments()->bySyntaxNodeThenAttempt()->limit(ProcessRun::SEGMENT_LIMIT)->get();

        return array_values($segments->map(fn (SegmentRun $segment) => $this->ofSegment($segment))->all());
    }

    public function ofSegment(SegmentRun $segment): SegmentActivity
    {
        $newest = $this->chunk->newestForSegment($segment->id)->optional()->resolve()->getOrElse(null);
        $started = $segment->started_at ?? $segment->created_at;
        $until = $segment->ended_at ?? CarbonImmutable::now();

        $lifecycle = $this->lifecycleOf($segment->lifecycle);

        $elapsedSeconds = $this->elapsedSeconds($started, $until);
        $lastActivityAt = $newest === null ? '' : $newest->captured_at->toIso8601String();
        $latestLine = $this->latestLine($newest);

        return new SegmentActivity(
            $segment->id,
            $segment->operation,
            $lifecycle,
            $elapsedSeconds,
            $segment->stream_offsets,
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
