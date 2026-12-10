<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Search\Contracts\Work\WorkAllowance;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Dto;

/**
 * What one provider call is asked: who reads, the words, the scope the caller chose, the source being asked, how
 * many hits it may return, the work it may still do and where it stopped last time, when it has run before.
 * RefreshCandidateQuery is the query that rereads hits the search already holds.
 *
 * @deprecated
 */
final class SearchQuery extends Dto
{
    public const int HIT_LIMIT = 51;

    public function __construct(
        public readonly SearchReader $reader,
        public readonly SearchText $words,
        public readonly SearchScope $scope,
        public readonly string $sourceKey,
        #[Between(1, self::HIT_LIMIT)]
        public readonly int $pageAllowance,
        public readonly WorkAllowance $budget,
        public readonly SourcePosition|null $position = null,
    ) {}

    /**
     * The same query, resumed from the position the source reported last, with its allowance renewed.
     */
    public function resumedAt(SourcePosition $position): self
    {
        return new self(
            $this->reader,
            $this->words,
            $this->scope,
            $this->sourceKey,
            $this->pageAllowance,
            $this->budget->renewed(),
            $position,
        );
    }

    /**
     * @param  list<HitIdentity>  $candidates
     */
    public function refreshing(array $candidates): RefreshCandidateQuery
    {
        RefreshCandidateQuery::validate(['original' => $this, 'candidates' => $candidates]);

        return new RefreshCandidateQuery($this, $candidates);
    }
}
