<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Support;

use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Contracts\MandatorySkill;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCatalogue as SkillCatalogueContract;
use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Enums\SkillOrigin;
use App\Deprecated\Skills\Exceptions\SkillConditionInvalid;
use App\Deprecated\Skills\Exceptions\SkillConflict;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use App\Deprecated\Skills\Exceptions\SkillMissing;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use App\Deprecated\Skills\SkillRegistry;
use App\Deprecated\Skills\StoredSkill;
use Illuminate\Contracts\Container\Container;

/**
 * The checked catalogue of one request: every declared skill built through the container, its key checked against its
 * owner and every other key, its condition checked as a tree, and rendered; then every stored skill visible here.
 *
 * @deprecated
 */
final readonly class SkillCatalogue implements SkillCatalogueContract
{
    /**
     * @param  array<string, SkillEntry>  $skillsByKey
     */
    private function __construct(
        private array $skillsByKey,
    ) {}

    /**
     * @param  iterable<StoredSkill>  $stored
     *
     * @throws SkillConflict when two owners declare one key
     * @throws SkillDeclarationInvalid when a shipped skill's condition, sections or text are invalid, naming its owner
     *                                 and key
     */
    public static function build(
        SkillRegistry $registry,
        Container $container,
        CanonicalRenderer $renderer,
        ConditionTree $conditions,
        iterable $stored,
    ): self {
        $skillsByKey = self::shippedSkills($registry, $container, $renderer, $conditions);

        $skillsByKey = self::withStoredSkills($skillsByKey, $stored, $renderer);

        return new self($skillsByKey);
    }

    public function all(): array
    {
        return array_values($this->skillsByKey);
    }

    public function find(SkillKey $key): SkillEntry
    {
        return $this->skillsByKey[$key->key] ?? throw SkillMissing::for($key);
    }

    /**
     * @return array<string, SkillEntry>
     */
    private static function shippedSkills(
        SkillRegistry $registry,
        Container $container,
        CanonicalRenderer $renderer,
        ConditionTree $conditions,
    ): array {
        $skillsByKey = [];

        foreach ($registry->owners() as $owner) {
            foreach ($owner->skills as $class) {
                /**
                 * @var Skill $skill
                 */
                $skill = $container->make($class);
                $key = SkillKey::fromString($skill->key());
                $owner->assertKey($key);

                if (self::hasDuplicateSkillKey($key, $skillsByKey)) {
                    throw SkillConflict::between($key->key, $skillsByKey[$key->key]->owner, $owner->name);
                }

                try {
                    $condition = $conditions->validate($skill->condition());
                    $rendered = $renderer->render($skill, $owner);

                    $skillsByKey[$key->key] = new SkillEntry(
                        $key,
                        $skill->name(),
                        $owner->name,
                        SkillOrigin::Shipped,
                        $skill->description(),
                        $condition,
                        null,
                        $rendered,
                        $skill instanceof MandatorySkill,
                    );
                } catch (SkillSourceInvalid|SkillConditionInvalid|SkillDeclarationInvalid $invalid) {
                    throw SkillDeclarationInvalid::inSkill($owner->name, $key->key, $invalid);
                }
            }
        }

        return $skillsByKey;
    }

    /**
     * @param  array<string, SkillEntry>  $byKey
     * @param  iterable<StoredSkill>  $stored
     * @return array<string, SkillEntry>
     */
    private static function withStoredSkills(
        array $byKey,
        iterable $stored,
        CanonicalRenderer $renderer,
    ): array {
        $storedOwner = SkillOwner::stored();

        foreach ($stored as $storedSkill) {
            $key = SkillKey::fromString($storedSkill->key());

            if (self::hasDuplicateSelectedKey($key, $byKey)) {
                throw SkillConflict::between($key->key, $byKey[$key->key]->owner, $storedOwner->name);
            }

            $storedRendered = $renderer->render($storedSkill, $storedOwner);

            $byKey[$key->key] = new SkillEntry(
                $key,
                $storedSkill->name(),
                $storedOwner->name,
                SkillOrigin::Stored,
                $storedSkill->description(),
                $storedSkill->condition(),
                $storedSkill->revisionNumber(),
                $storedRendered,
                false,
            );
        }

        return $byKey;
    }

    /**
     * @param  array<array-key, mixed>  $skillsByKey
     */
    private static function hasDuplicateSkillKey(SkillKey $key, array $skillsByKey): bool
    {
        return array_key_exists($key->key, $skillsByKey);
    }

    /**
     * @param  array<array-key, mixed>  $byKey
     */
    private static function hasDuplicateSelectedKey(SkillKey $key, array $byKey): bool
    {
        return array_key_exists($key->key, $byKey);
    }
}
