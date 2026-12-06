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

    /**
     * The current revision of each of these skills, by skill id, in one query; a skill without one is left out.
     *
     * @param  list<Skill>  $skills
     * @return SkillRevisionResolver<array<string, SkillRevision>>
     */
    public static function currentOfEach(array $skills): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCurrentOfEach($query, $skills));
    }

    /**
     * @param  JournalBuilder<SkillRevision>  $query
     * @param  list<Skill>  $skills
     * @return array<string, SkillRevision>
     */
    private static function readCurrentOfEach(JournalBuilder $query, array $skills): array
    {
        $revisionIds = array_map(fn (Skill $skill) => $skill->current_revision_id, $skills);
        $currentIds = array_filter($revisionIds);
        $ids = array_values($currentIds);

        if ($ids === []) {
            return [];
        }

        return $query->whereKey($ids)->get()->keyBy('skill_id')->all();
    }

    /**
     * The skill's revision with this number.
     *
     * @return SkillRevisionResolver<SkillRevision>
     */
    public static function numbered(Skill $skill, int $revision): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNumbered($query, $skill, $revision));
    }

    /**
     * @param  JournalBuilder<SkillRevision>  $query
     */
    private static function readNumbered(JournalBuilder $query, Skill $skill, int $revision): SkillRevision
    {
        return $query->ofSkill($skill)->atRevision($revision)->firstOrFail();
    }

    /**
     * The number the skill's next revision takes.
     *
     * @return SkillRevisionResolver<int>
     */
    public static function nextRevisionOf(Skill $skill): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextRevisionOf($query, $skill));
    }

    /**
     * @param  JournalBuilder<SkillRevision>  $query
     */
    private static function readNextRevisionOf(JournalBuilder $query, Skill $skill): int
    {
        return (int) $query->ofSkill($skill)->max('revision') + 1;
    }
}
