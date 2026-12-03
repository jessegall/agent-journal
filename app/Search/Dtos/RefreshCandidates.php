<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Search\Contracts\Work\WorkAllowance;
use App\Search\Exceptions\SearchBatchInvalid;
use Spatie\LaravelData\Dto;

/**
 * A query that rereads hits the search already holds: the original words and at most 51 identities of this
 * source. The provider rereads them in bulk, checks live access and answers each that still matches; it never
 * moves its forward position.
 */
final class RefreshCandidates extends Dto
{
    /**
     * Who rereads the hits, the same reader as the original query's.
     */
    public readonly SearchReader $reader;

    /**
     * @param  list<HitIdentity>  $candidates
     *
     * @throws SearchBatchInvalid
     */
    public function __construct(
        public readonly SearchQuery $original,
        public readonly array $candidates,
    ) {
        $this->reader = $original->reader;

        if (count($candidates) > SearchQuery::HIT_LIMIT) {
            throw SearchBatchInvalid::tooManyCandidates(SearchQuery::HIT_LIMIT);
        }
    }

    /**
     * The work this reread may still do, the original query's allowance.
     */
    public function budget(): WorkAllowance
    {
        return $this->original->budget;
    }

    /**
     * The source whose held hits are reread.
     */
    public function sourceKey(): string
    {
        return $this->original->sourceKey;
    }

    /**
     * The words the held hits must still match.
     */
    public function words(): SearchWords
    {
        return $this->original->words;
    }

    public function requests(HitIdentity $identity): bool
    {
        return array_any($this->candidates, fn (HitIdentity $candidate) => $candidate->equals($identity));
    }

    /**
     * The record ids asked about, once each, for the provider's bulk reread.
     *
     * @return list<string>
     */
    public function recordIds(): array
    {
        $ids = array_map(fn (HitIdentity $candidate) => $candidate->recordId, $this->candidates);

        return array_values(array_unique($ids));
    }
}
