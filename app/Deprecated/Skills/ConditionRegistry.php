<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Skills\Dtos\SkillConditionDefinition;
use App\Deprecated\Skills\Exceptions\SkillConditionConflict;

/**
 * Every named condition type the installed domains and modules register, by key, with the owner that registered it.
 *
 * @deprecated
 */
final readonly class ConditionRegistry
{
    /**
     * @param  array<string, SkillConditionDefinition>  $definitions
     */
    private function __construct(private array $definitions) {}

    /**
     * @param  array<string, list<SkillConditionDefinition>>  $byOwner  each owner's definitions, by owner name
     *
     * @throws SkillConditionConflict when two owners register one key
     */
    public static function of(array $byOwner): self
    {
        $definitions = self::uniqueDefinitions($byOwner);

        return new self($definitions);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->definitions);
    }

    /**
     * The registration of an installed key; callers ask has() first.
     */
    public function definition(string $key): SkillConditionDefinition
    {
        return $this->definitions[$key];
    }

    /**
     * @param  array<string, list<SkillConditionDefinition>>  $byOwner
     * @return array<string, SkillConditionDefinition>
     */
    private static function uniqueDefinitions(array $byOwner): array
    {
        $definitions = [];
        $owners = [];

        foreach ($byOwner as $owner => $declaredRegistrations) {
            foreach ($declaredRegistrations as $definition) {
                if (self::hasDuplicateConditionKey($definition, $definitions)) {
                    throw SkillConditionConflict::between($definition->key, $owners[$definition->key], $owner);
                }

                $definitions[$definition->key] = $definition;
                $owners[$definition->key] = $owner;
            }
        }

        return $definitions;
    }

    /** @param  array<array-key, mixed>  $definitions */
    private static function hasDuplicateConditionKey(
        SkillConditionDefinition $definition,
        array $definitions,
    ): bool {
        return array_key_exists($definition->key, $definitions);
    }
}
