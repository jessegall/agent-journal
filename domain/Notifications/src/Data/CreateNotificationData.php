<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new notification is made with.
 */
final class CreateNotificationData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Present]
        public readonly string $text,
        #[Present, Max(64)]
        public readonly string $recipient,
    ) {}

    /**
     * A notification of the title and text for the recipient.
     */
    public static function of(string $title, string $text, string $recipient): self
    {
        return self::from([
            'title' => $title,
            'text' => $text,
            'recipient' => $recipient,
        ]);
    }
}
