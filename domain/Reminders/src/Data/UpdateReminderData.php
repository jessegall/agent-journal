<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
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
        #[WithCast(DateTimeInterfaceCast::class, format: ['Y-m-d\\TH:i:sP', 'Y-m-d H:i'])]
        public readonly CarbonImmutable|Optional $dueAt = new Optional(),
        public readonly ReminderStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The value with only its status given.
     */
    public static function fromReminderStatus(ReminderStatus $status): self
    {
        return self::from(['status' => $status]);
    }
}
