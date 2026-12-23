<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What an automation says in a chat.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final class AutomatedMessageData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(CreateMessageData::BODY_LENGTH_LIMIT)]
        public readonly string $text,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
