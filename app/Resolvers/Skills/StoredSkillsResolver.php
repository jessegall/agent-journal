<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Models\Support\JournalBuilder;
use App\Skills\Data\SkillRecipient;
use App\Skills\Models\Skill;
use App\Skills\StoredSkill;
use App\Support\Resolver\DelegatingResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current revision of every unretired stored skill visible in this environment, read in two queries.
 *
 * @extends DelegatingResolver<Collection<int, StoredSkill>>
 *
 * @deprecated
 */
#[Scoped]
final class StoredSkillsResolver extends DelegatingResolver
{
    private const int MOST_SKILLS = 1_000;

    protected function delegate(): StoredSkillsOfSkillsResolver
    {
        $skills = SkillResolver::withScope(self::activeSkills(...))->many()->resolve();

        return StoredSkillsOfSkillsResolver::forSkills($skills);
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    private static function activeSkills(JournalBuilder $query): void
    {
        $query->visibleIn(SkillRecipient::ENVIRONMENT)->unretired()->inKeyOrder()->limit(self::MOST_SKILLS);
    }
}
