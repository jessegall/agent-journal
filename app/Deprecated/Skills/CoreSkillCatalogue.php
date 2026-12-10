<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Support\ProjectCode;

/**
 * Core's own skills, read at start-up before the domains'.
 *
 * @deprecated
 */
final class CoreSkillCatalogue
{
    public const string OWNER = 'Core';

    /**
     * @return list<class-string<Skill>>
     */
    public static function skills(): array
    {
        return ProjectCode::in(__DIR__.'/Shipped', Skill::class);
    }

    /**
     * Core as a supplier of skills; its Markdown parts lie under the project's resources/skills.
     */
    public static function owner(): SkillOwner
    {
        return new SkillOwner(self::OWNER, base_path(), self::skills(), true);
    }
}
