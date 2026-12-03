<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One phase as its read gives it: its plan, place, title and revision, and the references of its tasks in order;
 * their state is read from Tasks.
 */
final class PhaseDetails extends Dto
{
    /**
     * @param  list<string>  $taskIds
     */
    public function __construct(
        public readonly string $id,
        public readonly string $planId,
        public readonly int $number,
        public readonly string $title,
        public readonly int $revision,
        public readonly array $taskIds,
    ) {}
}
