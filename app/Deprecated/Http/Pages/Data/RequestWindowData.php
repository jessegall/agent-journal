<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Data;

use App\Deprecated\Processes\Data\ReaderProofData;
use App\Deprecated\Processes\Data\RequestListItemData;
use App\Deprecated\Processes\Data\SampleData;
use App\Deprecated\Shell\Data\ProposalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command request as the owner reviews it: its state and next step, the
 * proposals with every revision, the samples, the readers with their proofs and the exit statuses still without a
 * sample.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestWindowData extends Data
{
    /**
     * @param  list<string>  $steps
     * @param  list<ProposalData>  $proposals
     * @param  list<SampleData>  $samples
     * @param  list<ReaderProofData>  $readers
     * @param  list<int>  $unsampledStatuses
     */
    public function __construct(
        public readonly RequestListItemData $request,
        public readonly array $steps,
        #[DataCollectionOf(ProposalData::class)]
        public readonly array $proposals,
        #[DataCollectionOf(SampleData::class)]
        public readonly array $samples,
        #[DataCollectionOf(ReaderProofData::class)]
        public readonly array $readers,
        public readonly array $unsampledStatuses,
        #[Ulid]
        public readonly string|null $activeRuleId,
        public readonly int $activeRevision,
        public readonly string $lineDigest,
    ) {}
}
