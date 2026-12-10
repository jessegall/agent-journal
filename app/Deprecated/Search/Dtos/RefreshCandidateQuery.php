<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Contracts\Work\WorkAllowance;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Search\Dtos\SearchQuery;
use App\Deprecated\Search\Dtos\SearchText;
use App\Deprecated\Search\Dtos\HitIdentity;

/**
 * A query that rereads hits the search already holds: the original words and at most 51 identities of this
 * source. The provider rereads them in bulk, checks live access and answers each that still matches; it never
 * moves its forward position.
 *
 * @deprecated
 */
final class RefreshCandidateQuery extends Dto
{
    /**
     * Who rereads the hits, the same reader as the original query's.
     */
    #[WithoutValidation]
    public readonly SearchReader $reader;

    /**
     * @param  list<HitIdentity>  $candidates
     */
    public function __construct(
        public readonly SearchQuery $original,
        #[Max(SearchQuery::HIT_LIMIT)]
        public readonly array $candidates,
    ) {
        $this->reader = $original->reader;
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
    public function words(): SearchText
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

        $unique = array_unique($ids);

        return array_values($unique);
    }
}
