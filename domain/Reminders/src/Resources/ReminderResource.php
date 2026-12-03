<?php

declare(strict_types=1);

namespace Domain\Reminders\Resources;

use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reminder as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ReminderResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $title,
        public readonly CarbonImmutable $dueAt,
        public readonly ReminderStatus $status,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
