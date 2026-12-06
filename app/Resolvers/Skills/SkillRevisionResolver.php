<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillRevisionResolverMakers;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillRevision records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillRevision>
 *
 * @method static ScopedRecords<SkillRevision, SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision>, SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision>, SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>, SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision>> historyOf(Skill $skill, int $limit)
 */
class SkillRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillRevisionResolverMakers<T>
     */
    use SkillRevisionResolverMakers;

    /**
     * The skill's revisions, newest first.
     *
     * @return ScopedRecords<SkillRevision, SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision>, SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision>, SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>, SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision>>
     */
    protected static function scopeHistoryOf(Skill $skill, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSkill($skill)->newestRevisionFirst()->limit($limit));
    }
}
