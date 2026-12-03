<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One reminder as a list shows it: its title, when it is due and where it stands.
 */
#[TypeScript]
final class ReminderCard extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $title,
        public readonly CarbonImmutable $dueAt,
        public readonly ReminderStatus $status,
    ) {}
}
