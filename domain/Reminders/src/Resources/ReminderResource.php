<?php

declare(strict_types=1);

namespace Domain\Reminders\Resources;

use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Spatie\LaravelData\Data;

/**
 * A reminder as it is sent out.
 */
final class ReminderResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly CarbonImmutable $dueAt,
        public readonly ReminderStatus $status,
    ) {}
}
