<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The tag that stays when two are joined.
 */
final class JoinTagsData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $into,
    ) {}

    /**
     * The tag, checked by its rules.
     */
    public static function new(string $into): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
