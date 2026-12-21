<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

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
        public readonly ChatSearchData|Optional $search = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $label,
        string $value,
        ChatSearchData|Optional $search = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
