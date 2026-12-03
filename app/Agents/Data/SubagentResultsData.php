<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Agents\Resources\SubagentResultData;

/**
 * The results of the jobs a parent waits on, in the order it asked for them, pending ones included.
 */
final class SubagentResultsData extends Data
{
    /**
     * @param  list<SubagentResultData>  $results
     */
    public function __construct(
        #[DataCollectionOf(SubagentResultData::class)]
        public readonly array $results,
    ) {}
}
