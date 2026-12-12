<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new notification is made with.
 */
final class CreateNotificationData extends JournalData
{
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        public readonly string $text,
        #[Max(64)]
        public readonly string $recipient,
    ) {}
}
