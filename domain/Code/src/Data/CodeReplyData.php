<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The answer a person writes to a comment on lines.
 */
final class CodeReplyData extends CommandData
{
    public function __construct(
        #[Max(20000)]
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
