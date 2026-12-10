<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use Domain\Notifications\Enums\NotificationStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a notification: each part left out stays as it is.
 */
final class UpdateNotificationData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $text = new Optional(),
        #[Max(64)]
        public readonly string|Optional $recipient = new Optional(),
        public readonly NotificationStatus|Optional $status = new Optional(),
    ) {}
}
