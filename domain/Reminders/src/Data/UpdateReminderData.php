<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a reminder: each part left out stays as it is.
 */
final class UpdateReminderData extends Data
{
    public function __construct(
        #[Max(400)]
        public readonly string|Optional $title = new Optional(),
        public readonly CarbonImmutable|Optional $dueAt = new Optional(),
        public readonly ReminderStatus|Optional $status = new Optional(),
    ) {}
}
