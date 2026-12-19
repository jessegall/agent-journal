<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new notification is made with.
 */
final class CreateNotificationData extends CommandData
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
     * The values, checked by their rules.
     */
    public static function new(string $title, string $text, string $recipient): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * A notification of the title and text for the recipient.
     */
    public static function of(string $title, string $text, string $recipient): self
    {
        return self::new($title, $text, $recipient);
    }
}
