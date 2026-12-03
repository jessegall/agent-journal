<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Search\Contracts\Work\WorkAllowance;
use App\Search\Exceptions\SearchValueInvalid;
use Spatie\LaravelData\Dto;

/**
 * What one provider call is asked: who reads, the words, the scope the caller chose, the source being asked, how
 * many hits it may return, the work it may still do and where it stopped last time, when it has run before.
 * RefreshCandidates is the query that rereads hits the search already holds.
 */
final class SearchQuery extends Dto
{
    public const int HIT_LIMIT = 51;

    /**
     * @throws SearchValueInvalid
     */
    public function __construct(
        public readonly SearchReader $reader,
        public readonly SearchWords $words,
        public readonly SearchScope $scope,
        public readonly string $sourceKey,
        public readonly int $pageAllowance,
        public readonly WorkAllowance $budget,
        public readonly SourcePosition|null $position = null,
    ) {
        if ($pageAllowance < 1 || $pageAllowance > self::HIT_LIMIT) {
            throw SearchValueInvalid::outOfRange('page allowance', self::HIT_LIMIT);
        }
    }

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
    public function refreshing(array $candidates): RefreshCandidates
    {
        return new RefreshCandidates($this, $candidates);
    }
}
