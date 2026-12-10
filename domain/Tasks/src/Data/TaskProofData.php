<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskProof;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One proof of a task as its Proofs tab lists it: the check, its run and producer, the process run it was bound to,
 * and its receipt and outcome once its result was published.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskProofData extends Data
{
    #[Computed, Ulid]
    public string $id {
        get => $this->proof->id;
    }

    #[Computed]
    public string $operation {
        get => $this->proof->operation;
    }

    #[Computed]
    public int $runNumber {
        get => $this->proof->runNumber;
    }

    #[Computed]
    public string $authorType {
        get => $this->proof->authorType;
    }

    #[Computed, Ulid]
    public string $authorId {
        get => $this->proof->authorId;
    }

    #[Computed, Ulid]
    public string $processRunId {
        get => $this->proof->processRunId;
    }

    #[Computed]
    public CarbonImmutable $registeredAt {
        get => $this->proof->registeredAt;
    }

    public function __construct(
        #[Hidden]
        public readonly TaskProof $proof,
        #[Ulid]
        public readonly string|Optional $receiptId = new Optional(),
        public readonly string|Optional $outcome = new Optional(),
        public readonly CarbonImmutable|Optional $boundAt = new Optional(),
    ) {}

    public static function fromTaskProof(TaskProof $proof): self
    {
        $payloads = array_filter([
            'proof' => $proof,
            'receiptId' => $proof->receiptId,
            'outcome' => $proof->outcome,
            'boundAt' => $proof->boundAt,
        ], fn (mixed $proofValue) => $proofValue !== null);

        return self::from($payloads);
    }
}
