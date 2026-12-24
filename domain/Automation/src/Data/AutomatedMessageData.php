<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * What an automation says in a chat.
 */
final class AutomatedMessageData extends CommandData
{
    /**
     * @param  string  $text
     * @param  Option<string>  $to
     */
    public function __construct(
        #[Trimmed]
        #[Max(CreateMessageData::BODY_LENGTH_LIMIT)]
        public readonly string $text,
        #[Rule('ulid')]
        public readonly Option $to = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
