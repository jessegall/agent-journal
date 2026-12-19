<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The reply written in the chat of a record's mark: its text.
 */
final class ReplyToChatMarkData extends CommandData
{
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $body): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
