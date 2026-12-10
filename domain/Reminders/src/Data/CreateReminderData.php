<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new reminder is made with.
 */
final class CreateReminderData extends Data
{
    public function __construct(
        #[Max(400)]
        public readonly string $title,
        public readonly CarbonImmutable $dueAt,
    ) {}
}
