<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\AutomationDomain;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * What an automation says in a chat.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final class AutomatedMessageData extends CommandData
{
    /** @param Option<string> $to */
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
