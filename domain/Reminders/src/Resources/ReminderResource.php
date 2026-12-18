<?php

declare(strict_types=1);

namespace Domain\Reminders\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A reminder as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ReminderResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  CarbonImmutable  $dueAt
     * @param  ReminderStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly CarbonImmutable $dueAt,
        public readonly ReminderStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
