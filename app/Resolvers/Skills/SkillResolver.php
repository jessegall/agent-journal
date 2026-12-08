<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Skills\Concerns\SkillResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillResolverScopes;
use App\Skills\Models\Skill;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Skill>
 */
class SkillResolver extends ModelResolver
{
    use SkillResolverIdeSupport;
    use SkillResolverScopes;

    /**
     * The skill with this journal number.
     *
     * @return ScopedRecordSelection<Skill>
     */
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
