<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Agents\Resources\SubagentMessageData;

/**
 * One delegated job as its viewer opens it: its messages, brief first, how it stands or why it ended, the time it has
 * taken and the time its child actually ran within it; billing is not observed and shows as unavailable.
 */
#[TypeScript]
final class SubagentDetailData extends Data
{
    /**
     * @param  list<SubagentMessageData>  $messages
     * @param  list<SubagentEvidenceData>  $evidence  the work the job left, from each domain that has some
     */
    public function __construct(
        public readonly SubagentSummaryData $summary,
        #[DataCollectionOf(SubagentMessageData::class)]
        public readonly array $messages,
        public readonly string|null $reason,
        public readonly CarbonImmutable $deadline,
        public readonly int $wallSeconds,
        public readonly int $runSeconds,
        public readonly bool $isBillingObserved,
        #[DataCollectionOf(SubagentEvidenceData::class)]
        public readonly array $evidence,
    ) {}
}
