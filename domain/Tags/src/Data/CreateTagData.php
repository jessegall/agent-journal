<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The name of a new tag.
 */
final class CreateTagData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(Tag::NAME_LIMIT)]
        public readonly string $name,
    ) {}

    /**
     * The name, checked by its rules.
     */
    public static function new(string $name): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
