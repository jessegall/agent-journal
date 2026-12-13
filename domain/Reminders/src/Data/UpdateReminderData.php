<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a reminder; a field left out is not changed.
 */
final class UpdateReminderData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(400)]
        public readonly string|Optional $title = new Optional(),
        public readonly CarbonImmutable|Optional $dueAt = new Optional(),
        public readonly ReminderStatus|Optional $status = new Optional(),
    ) {}
}
