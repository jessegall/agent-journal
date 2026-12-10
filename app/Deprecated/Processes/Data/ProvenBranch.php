<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Shell\Enums\Outcome;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One exit branch a reader proof covers: the real sample run and segment that ended with its status, the branch's
 * outcome, and the digest of each stream's chunk manifest the reader was replayed over.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProvenBranch extends Data
{
    /**
     * @param  array<string, string>  $manifests  stream => digest of its chunk checksums in offset order
     */
    public function __construct(
        public readonly int $status,
        public readonly Outcome $outcome,
        #[Ulid]
        public readonly string $processRunId,
        #[Ulid]
        public readonly string $segmentRunId,
        public readonly array $manifests,
    ) {}

    /**
     * @param  array<string, string>  $manifests
     */
    public static function branchOf(
        VerificationContract $contract,
        SegmentRunResource $segment,
        array $manifests,
    ): self {
        $outcome = $contract->exits->outcomeOf($segment->endCode);

        return new self($segment->endCode, $outcome, $segment->processRunId, $segment->id, $manifests);
    }
}
