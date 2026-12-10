<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Bus\Contracts\BatchOutcome;
use App\Deprecated\Data\Attributes\Rules\StrictlyOrdered;
use App\Deprecated\Search\Enums\FailureReason;
use App\Deprecated\Search\Exceptions\SearchBatchInvalid;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SearchQuery;
use App\Deprecated\Search\Dtos\ExhaustedOutcome;
use App\Deprecated\Search\Dtos\SourcePosition;
use App\Deprecated\Search\Dtos\MoreOutcome;
use App\Deprecated\Search\Dtos\ScanningOutcome;
use App\Deprecated\Search\Dtos\FailedOutcome;
use App\Deprecated\Search\Dtos\RefreshCandidateQuery;
use App\Deprecated\Search\Dtos\RefreshedOutcome;
use App\Deprecated\Search\Dtos\HitIdentity;
use App\Deprecated\Search\Dtos\SearchResult;

/**
 * What one provider call answers: the read version it observed, its certified hits in order and exactly one
 * outcome. Exhausted and more carry hits, more at least one; scanning and failed carry none; a refreshed batch
 * answers only the candidates it was asked about. A failed batch observed no version.
 *
 * @deprecated
 */
final class SearchBatch extends Dto
{
    /**
     * @param  list<SearchResult>  $hits
     */
    private function __construct(
        public readonly string|null $observedVersion,
        #[Max(SearchQuery::HIT_LIMIT), StrictlyOrdered]
        public readonly array $hits,
        public readonly BatchOutcome $outcome,
    ) {}

    /**
     * The answer of a source the reader may search nothing of: no hits and no work left.
     */
    public static function nothing(): self
    {
        return self::exhausted('', []);
    }

    /**
     * @param  list<SearchResult>  $hits
     */
    public static function exhausted(string $observedVersion, array $hits): self
    {
        return self::checked($observedVersion, $hits, new ExhaustedOutcome());
    }

    /**
     * @param  list<SearchResult>  $hits
     */
    public static function more(string $observedVersion, array $hits, SourcePosition $nextSeek): self
    {
        if (! self::hasHits($hits)) {
            throw SearchBatchInvalid::moreWithoutHits();
        }

        return self::checked($observedVersion, $hits, new MoreOutcome($nextSeek));
    }

    public static function scanning(string $observedVersion, SourcePosition $nextWork): self
    {
        return new self($observedVersion, [], new ScanningOutcome($nextWork));
    }

    public static function failed(FailureReason $reason): self
    {
        return new self(null, [], new FailedOutcome($reason));
    }

    /**
     * The current matches of the candidates a refresh asked about; a candidate with no match here is dropped.
     *
     * @param  list<SearchResult>  $matches
     */
    public static function refreshed(string $observedVersion, RefreshCandidateQuery $query, array $matches): self
    {
        foreach ($matches as $match) {
            $identity = $match->identity($query->sourceKey());

            if (! $query->requests($identity)) {
                throw SearchBatchInvalid::notRequested($identity->key());
            }
        }

        return self::checked($observedVersion, $matches, new RefreshedOutcome());
    }

    /**
     * The current match of one refreshed candidate, or null when the source dropped it.
     */
    public function currentMatch(HitIdentity $identity): SearchResult|null
    {
        foreach ($this->hits as $hit) {
            if ($hit->identity($identity->sourceKey)->equals($identity)) {
                return $hit;
            }
        }

        return null;
    }

    /**
     * The bytes of this batch's hits as a search would carry them, to refuse a provider whose output is too large.
     */
    public function byteSize(): int
    {
        $sizes = array_map(fn (SearchResult $hit) => $hit->byteSize(), $this->hits);

        return array_sum($sizes);
    }

    public function hasFailed(): bool
    {
        return $this->outcome instanceof FailedOutcome;
    }

    public function isExhausted(): bool
    {
        return $this->outcome instanceof ExhaustedOutcome;
    }

    /**
     * The batch of these hits, refused when they are more than a batch holds or out of order.
     *
     * @param  list<SearchResult>  $hits
     */
    private static function checked(string $observedVersion, array $hits, BatchOutcome $outcome): self
    {
        self::validate(['observedVersion' => $observedVersion, 'hits' => $hits, 'outcome' => $outcome]);

        return new self($observedVersion, $hits, $outcome);
    }

    /**
     * @param  array<array-key, mixed>  $hits
     *
     * @phpstan-assert-if-true !array{} $hits
     */
    private static function hasHits(array $hits): bool
    {
        return $hits !== [];
    }
}
