<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\CommandData;

/**
 * A skill the journal ships in a domain's resources/skills folder, under the key that stays the same when its name changes.
 */
final class ShippedSkillData extends CommandData
{
    public function __construct(
        public readonly string $key,
        public readonly CreateSkillData $skill,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $key, CreateSkillData $skill): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
