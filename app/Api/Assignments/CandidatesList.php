<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Assignments\Data\CandidatesDefinitionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The candidate sets an auto-assignment of one kind of record can take from.
 */
final class CandidatesList extends Data
{
    /**
     * @param  list<CandidatesDefinitionData>  $candidates
     */
    public function __construct(
        #[DataCollectionOf(CandidatesDefinitionData::class)]
        public readonly array $candidates,
    ) {}
}
