<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Exceptions\SkillAlwaysOn;
use App\Deprecated\Skills\Shipped\JournalSkill;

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
