<?php

declare(strict_types=1);

namespace Domain\Notifications\Resources;

use Domain\Notifications\Enums\NotificationStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A notification as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class NotificationResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $text,
        public readonly string $recipient,
        public readonly NotificationStatus $status,
    ) {}

    /**
     * The notice that says where the notification now stands.
     */
    public function statusNotice(): string
    {
        return "Notification {$this->number}: {$this->status->label()}.";
    }
}
