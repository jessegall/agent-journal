<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Processes\Contracts\StoredOutput;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\SegmentRun;
use Domain\Chat\Data\StreamPositionData;
use Domain\Chat\Data\TerminalFragmentData;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Data\TerminalScrollScopeData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Enums\TerminalDirection;
use Domain\Chat\Http\Support\TerminalOccurrence;
use Domain\Chat\Http\Support\TerminalPosition;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<TerminalLinesPageData>
 *
 * @implements ScrollPageResolver<TerminalLinesPageData>
 */
#[Scoped]
final class TerminalOutputResolver extends PageDataResolver implements ScrollPageResolver
{
    private const int BLOCK_SIZE = 4096;

    private function __construct(
        private readonly StoredOutput $output,
        private readonly Encrypter $encryption,
        private readonly TerminalOccurrence $occurrence,
        private readonly TerminalScrollScopeData $scope,
        private readonly SegmentRun|null $segment,
        private readonly TerminalPosition|null $position,
        private readonly string|null $token,
        private readonly int $requestId,
        private readonly StreamPositionData|null $anchor,
    ) {}

    public static function forOccurrence(
        TerminalOccurrence $occurrence,
        TerminalScrollScopeData $scope,
        SegmentRun|null $segment,
        TerminalPosition|null $position,
        string|null $token,
        int $requestId,
        StreamPositionData|null $anchor = null,
    ): self {
        return self::construct(
            occurrence: $occurrence,
            scope: $scope,
            segment: $segment,
            position: $position,
            token: $token,
            requestId: $requestId,
            anchor: $anchor,
        );
    }

    protected function resolveValue(): TerminalLinesPageData
    {
        $fragments = [];
        $starts = [];
        $ends = [];
        $hasEarlier = false;

        foreach ($this->occurrence->streams() as $stream) {
            $available = $this->availableOf($stream);
            $start = $this->startOf($stream, $available);
            $end = min($start + self::BLOCK_SIZE, $available);
            $fragment = $this->fragment($stream, $start, $end);
            $ends[] = new StreamPositionData($stream, $fragment->endByte ?? $start);
            $starts[] = new StreamPositionData($stream, $start);
            $hasEarlier = $hasEarlier || $start > 0;

            if ($fragment !== null) {
                $fragments[] = $fragment;
            }
        }

        return TerminalLinesPageData::from([
            'status' => ScrollReadStatus::Ready,
            'requestId' => $this->requestId,
            'scope' => $this->scope->output,
            'segmentId' => $this->segment?->id,
            'fragments' => $fragments,
            'starts' => $starts,
            'ends' => $ends,
            'earlier' => $this->earlierToken($hasEarlier, $starts),
            'later' => $this->positionToken(TerminalDirection::Later, $ends),
        ]);
    }

    public function itemsField(): string
    {
        return 'fragments';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata($this->scope->position, $page->earlier, $page->later, $this->token ?? 1);
    }

    private function availableOf(OutputStream $stream): int
    {
        if ($this->segment === null) {
            return 0;
        }

        return $this->segment->committedLengthOf($stream);
    }

    /**
     * @param  list<StreamPositionData>  $starts
     */
    private function earlierToken(bool $hasEarlier, array $starts): string|null
    {
        if (! $hasEarlier) {
            return null;
        }

        return $this->positionToken(TerminalDirection::Earlier, $starts);
    }

    private function anchoredEnd(OutputStream $stream, int $available): int
    {
        if ($this->anchor?->stream !== $stream) {
            return $available;
        }

        return min($this->anchor->byte + 1, $available);
    }

    private function startOf(OutputStream $stream, int $available): int
    {
        if ($this->position === null) {
            $end = $this->anchoredEnd($stream, $available);

            return self::aligned(max(0, $end - 1));
        }

        $offset = min($this->position->offsetOf($stream), $available);

        return match ($this->position->direction) {
            TerminalDirection::Earlier => self::aligned(max(0, $offset - 1)),
            TerminalDirection::Later => self::aligned($offset),
        };
    }

    private static function aligned(int $byte): int
    {
        return intdiv($byte, self::BLOCK_SIZE) * self::BLOCK_SIZE;
    }

    private function fragment(OutputStream $stream, int $start, int $end): TerminalFragmentData|null
    {
        if ($this->segment === null || $end <= $start) {
            return null;
        }

        if ($this->position?->direction === TerminalDirection::Earlier && $this->position->offsetOf($stream) === 0) {
            return null;
        }

        $raw = $this->output->range($this->segment, $stream, $start, $end - $start);

        return TerminalFragmentData::from([
            'fragmentKey' => "{$this->occurrence->runId}:{$this->segment->id}:{$stream->value}:{$start}",
            'stream' => $stream,
            'startByte' => $start,
            'endByte' => $start + strlen($raw),
            'bytesBase64' => base64_encode($raw),
        ]);
    }

    /** @param  list<StreamPositionData>  $offsets */
    private function positionToken(TerminalDirection $direction, array $offsets): string|null
    {
        if ($this->segment === null) {
            return null;
        }

        return $this->encryption->encrypt(new TerminalPosition(
            $this->occurrence->key,
            $this->segment->id,
            $direction,
            $offsets,
        ));
    }
}
