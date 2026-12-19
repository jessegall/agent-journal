<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A detail a chat mark learns after it was drawn, such as how many results a search returned.
 */
final class UpdateChatMarkData extends CommandData
{
    public function __construct(
        #[Max(60)]
        public readonly string $label,
        #[Max(400)]
        public readonly string $value,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $label, string $value): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
