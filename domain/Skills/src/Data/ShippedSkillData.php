<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\CommandData;

/**
 * A skill the journal ships in a domain's resources/skills folder, under the key that stays the same when its name changes.
 */
final class ShippedSkillData extends CommandData
{
    /**
     * @param  string  $key
     * @param  CreateSkillData  $skill
     * @param  list<array<string, mixed>>  $triggers  the rows of the conditions it ships with
     */
    public function __construct(
        public readonly string $key,
        public readonly CreateSkillData $skill,
        public readonly array $triggers = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $key
     * @param  CreateSkillData  $skill
     * @param  list<array<string, mixed>>  $triggers
     * @return static
     */
    public static function new(string $key, CreateSkillData $skill, array $triggers = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The same skill with these rows after its own.
     *
     * @param  list<array<string, mixed>>  $triggers
     * @return self
     */
    public function withTriggers(array $triggers): self
    {
        return clone ($this, ['triggers' => [...$this->triggers, ...$triggers]]);
    }
}
