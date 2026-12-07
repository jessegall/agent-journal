<?php

declare(strict_types=1);

namespace App\Skills;

use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Exceptions\SkillAlwaysOn;
use App\Skills\Shipped\JournalSkill;

/**
 * Which skills a switch or a profile's access may change: a skill the catalogue knows, never the journal's own.
 */
final readonly class SwitchableSkillCheck
{
    /**
     * The key, once the catalogue knows the skill and it is not the always-on journal skill.
     */
    public static function switchable(SkillRepository $skills, SkillKey $key): SkillKey
    {
        $skills->find($key);

        if (self::isJournalSkill($key)) {
            throw SkillAlwaysOn::for($key);
        }

        return $key;
    }

    private static function isJournalSkill(\App\Skills\Dtos\SkillKey $key): bool
    {
        return $key->key === new JournalSkill()->key();
    }
}
