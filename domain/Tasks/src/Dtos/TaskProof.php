<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One check of a task run as its proofs list it: what was checked, the run it checks, who asked for it, the process
 * run it was bound to, and, once the run's result was published, the receipt, its outcome and when it was bound.
 *
 * @deprecated
 */
final class TaskProof extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $operation,
        public readonly int $runNumber,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        #[Ulid]
        public readonly string $processRunId,
        #[Ulid]
        public readonly string|null $receiptId,
        public readonly string|null $outcome,
        public readonly CarbonImmutable $registeredAt,
        public readonly CarbonImmutable|null $boundAt = null,
    ) {}
}
