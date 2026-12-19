<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Notifications\Enums\NotificationStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a notification; a field left out is not changed.
 */
final class UpdateNotificationData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $text = new Optional(),
        #[Max(64)]
        public readonly string|Optional $recipient = new Optional(),
        public readonly NotificationStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $text = new Optional(),
        string|Optional $recipient = new Optional(),
        NotificationStatus|Optional $status = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromNotificationStatus(NotificationStatus $status): self
    {
        return self::new(status: $status);
    }
}
