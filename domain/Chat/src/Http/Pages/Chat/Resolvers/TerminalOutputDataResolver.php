<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\StoredOutput;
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
final class TerminalOutputDataResolver extends PageDataResolver implements ScrollPageResolver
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
        private readonly StreamPositionData|null $anchor = null,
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
        $hasOlder = false;

        foreach ($this->occurrence->streams() as $stream) {
            $available = $this->availableOf($stream);
            $start = $this->startOf($stream, $available);
            $end = min($start + self::BLOCK_SIZE, $available);
            $fragment = $this->fragment($stream, $start, $end);
            $ends[] = new StreamPositionData($stream, $fragment->endByte ?? $start);
            $starts[] = new StreamPositionData($stream, $start);
            $hasOlder = $hasOlder || $start > 0;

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
            'older' => $this->olderToken($hasOlder, $starts),
            'later' => $this->positionToken(TerminalDirection::Later, $ends),
        ]);
    }

    public static function itemsField(): string
    {
        return 'fragments';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata($this->scope->position, $page->older, $page->later, $this->token ?? 1);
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
    private function olderToken(bool $hasOlder, array $starts): string|null
    {
        if (! $hasOlder) {
            return null;
        }

        return $this->positionToken(TerminalDirection::Older, $starts);
    }

    private function anchoredEnd(OutputStream $stream, int $available): int
    {
        if ($this->hasDifferentAnchorStream($stream)) {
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
            TerminalDirection::Older => self::aligned(max(0, $offset - 1)),
            TerminalDirection::Later => self::aligned($offset),
        };
    }

    private static function aligned(int $byte): int
    {
        return intdiv($byte, self::BLOCK_SIZE) * self::BLOCK_SIZE;
    }

    private function fragment(OutputStream $stream, int $start, int $end): TerminalFragmentData|null
    {
        $hasNoFragment = $this->hasNoOutputRange($end, $start) || $this->isAtStartOfOlderOutput($stream);

        if ($hasNoFragment) {
            return null;
        }

        $window = $this->segment->outputWindow($stream, $start, $end - $start);
        $raw = $this->output->bytesOf($window);

        return TerminalFragmentData::from([
            'fragmentKey' => "{$this->occurrence->runId}:{$this->segment->id}:{$stream->value}:{$start}",
            'stream' => $stream,
            'startByte' => $start,
            'endByte' => $start + strlen($raw),
            'bytesBase64' => base64_encode($raw),
        ]);
    }

    /**
     * @param  list<StreamPositionData>  $offsets
     */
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

    private function hasDifferentAnchorStream(OutputStream $stream): bool
    {
        return $this->anchor?->stream !== $stream;
    }

    /**
     * @phpstan-assert-if-false !=null $this->segment
     */
    private function hasNoOutputRange(int $end, int $start): bool
    {
        return $this->segment === null || $end <= $start;
    }

    private function isAtStartOfOlderOutput(OutputStream $stream): bool
    {
        return $this->position?->direction === TerminalDirection::Older && $this->position->offsetOf($stream) === 0;
    }
}
