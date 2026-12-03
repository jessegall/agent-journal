<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskProof;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One proof of a task as its Proofs tab lists it: the check, its run and producer, the process run it was bound to,
 * and its receipt and outcome once its result was published.
 */
#[TypeScript]
final class TaskProofData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $operation,
        public readonly int $runNumber,
        public readonly string $producerType,
        #[Ulid]
        public readonly string $producerId,
        #[Ulid]
        public readonly string $processRunId,
        public readonly CarbonImmutable $registeredAt,
        #[Ulid]
        public readonly string|Optional $receiptId = new Optional(),
        public readonly string|Optional $outcome = new Optional(),
        public readonly CarbonImmutable|Optional $boundAt = new Optional(),
    ) {}

    public static function fromTaskProof(TaskProof $proof): self
    {
        $payloads = array_filter([
            'id' => $proof->id,
            'operation' => $proof->operation,
            'runNumber' => $proof->runNumber,
            'producerType' => $proof->producerType,
            'producerId' => $proof->producerId,
            'processRunId' => $proof->processRunId,
            'registeredAt' => $proof->registeredAt,
            'receiptId' => $proof->receiptId,
            'outcome' => $proof->outcome,
            'boundAt' => $proof->boundAt,
        ], fn (mixed $proofValue) => $proofValue !== null);

        return self::from($payloads);
    }
}
