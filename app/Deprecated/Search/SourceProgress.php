<?php

declare(strict_types=1);

namespace App\Deprecated\Search;

use App\Deprecated\Bus\Contracts\BatchOutcome;
use App\Deprecated\Search\Dtos\BufferedHit;
use App\Deprecated\Search\Dtos\SearchBatch;
use App\Deprecated\Search\Dtos\SearchResult;
use App\Deprecated\Search\Dtos\SourcePosition;
use App\Deprecated\Search\Dtos\Support\BufferedSearchMatch;

/**
 * Where one source of a search stands: the position to ask it from next, whether its range is exhausted, the
 * certified hits it returned that are not shown yet, and how many calls in a row it timed out or stood still.
 *
 * @deprecated
 */
final class SourceProgress
{
    /**
     * @param  list<BufferedHit>  $buffer
     */
    public function __construct(
        public readonly string $sourceKey,
        public SourcePosition|null $position = null,
        public bool $isExhausted = false,
        public array $buffer = [],
        public int $stalls = 0,
        public bool $hasFailed = false,
    ) {}

    /**
     * Whether the source must be asked again before the search may emit past it.
     */
    public function awaitsRefill(): bool
    {
        return ! $this->isExhausted && $this->buffer === [];
    }

    public function isDone(): bool
    {
        return $this->isExhausted && $this->buffer === [];
    }

    /**
     * Keeps only the held hits the refresh still matches at the same score, and answers their current matches by key.
     *
     * @return array<string, SearchResult>
     */
    public function keepStillMatching(SearchBatch $current): array
    {
        $matches = $this->matchingHits($current);
        $this->buffer = $matches->buffer;

        return $matches->results;
    }

    public function head(): BufferedHit|null
    {
        return $this->buffer[0] ?? null;
    }

    public function dropHead(): void
    {
        array_shift($this->buffer);
    }

    /**
     * Holds a head again that was taken but not shown, so the next call shows it first.
     */
    public function putBack(BufferedHit $head): void
    {
        array_unshift($this->buffer, $head);
    }

    /**
     * Ends this source for the search after a batch it could not use; its held hits are dropped with it.
     */
    public function fail(): void
    {
        $this->isExhausted = true;
        $this->hasFailed = true;
        $this->buffer = [];
    }

    /**
     * Whether this source's head comes before the other's in the one global order; a source without a head never
     * leads.
     */
    public function comesBefore(self $other): bool
    {
        $head = $this->head();
        $otherHead = $other->head();

        return $head !== null && ($otherHead === null || $head->compare($otherHead) < 0);
    }

    /**
     * Takes a batch's outcome into this progress; false when a scan reported the position already held, so the call
     * made no progress.
     */
    public function take(BatchOutcome $outcome): bool
    {
        if ($outcome->isFailure()) {
            $this->fail();

            return true;
        }

        return $this->advancePosition($outcome);
    }

    private function matchingHits(SearchBatch $current): BufferedSearchMatch
    {
        $kept = [];
        $fresh = [];

        foreach ($this->buffer as $held) {
            $match = $current->currentMatch($held->identity);

            if ($this->hasSameScore($match, $held)) {
                $kept[] = $held;
                $fresh[$held->identity->key()] = $match;
            }
        }

        return new BufferedSearchMatch($kept, $fresh);
    }

    private function advancePosition(BatchOutcome $outcome): bool
    {
        $next = $outcome->nextPosition();
        $isStalled = ! $outcome->canCarryHits() && $next !== null && $this->position?->equals($next) === true;

        if ($isStalled) {
            return false;
        }

        $this->position = $next ?? $this->position;
        $this->isExhausted = $outcome->isLastBatch();

        return true;
    }

    /** @phpstan-assert-if-true !=null $match */
    private function hasSameScore(SearchResult|null $match, BufferedHit $held): bool
    {
        return $match !== null && $match->score === $held->score;
    }
}
