<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new notification is made with.
 */
final class CreateNotificationData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $text
     * @param  string  $recipient
     * @param  Option<string>  $occurrence  what it tells of; none for a notification of its own
     * @param  Option<CarbonImmutable>  $since  since when what it tells of holds; none for one without
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Present]
        public readonly string $text,
        #[Present, Max(64)]
        public readonly string $recipient,
        #[Max(255)]
        public readonly Option $occurrence = new None(),
        public readonly Option $since = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string  $text
     * @param  string  $recipient
     * @param  Option<string>  $occurrence  what it is about; the recipient is notified of it once
     * @param  Option<CarbonImmutable>  $since  since when it holds
     * @return static
     */
    public static function new(
        string $title,
        string $text,
        string $recipient,
        Option $occurrence = new None(),
        Option $since = new None(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
