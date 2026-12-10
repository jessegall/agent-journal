<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One page of a task's proofs, newest first, and the proof to read after for the next page while older ones remain.
 *
 * @deprecated
 */
final class TaskProofPage extends Dto
{
    /**
     * @param  list<TaskProof>  $proofs
     */
    public function __construct(
        public readonly array $proofs,
        public readonly string|null $nextAfter = null,
    ) {}
}
