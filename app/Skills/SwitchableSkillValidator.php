<?php

declare(strict_types=1);

namespace App\Skills;

use App\Skills\Contracts\SkillCatalogue;
use App\Skills\Dtos\SkillKey;
use App\Skills\Exceptions\SkillAlwaysOn;
use App\Skills\Shipped\JournalSkill;

/**
 * Which skills a switch or a profile's access may change: a skill the catalogue knows, never the journal's own.
 *
 * @deprecated
 */
final readonly class SwitchableSkillValidator
{
    /**
     * The key, once the catalogue knows the skill and it is not the always-on journal skill.
     */
    public static function switchable(SkillCatalogue $skills, SkillKey $key): SkillKey
    {
        $skills->find($key);

        if (self::isJournalSkill($key)) {
            throw SkillAlwaysOn::for($key);
        }

        return $key;
    }

    private static function isJournalSkill(SkillKey $key): bool
    {
        return $key->key === new JournalSkill()->key();
    }
}
