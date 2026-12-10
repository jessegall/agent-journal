<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Dto;

/**
 * A task as a list shows it: its number and title.
 *
 * @deprecated
 */
final class TaskSummary extends Dto
{
    public function __construct(
        public readonly int $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly CarbonImmutable $changedAt,
    ) {}
}
