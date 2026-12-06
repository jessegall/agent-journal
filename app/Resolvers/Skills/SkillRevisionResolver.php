<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\Generated\SkillRevisionResolverMakers;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<SkillRevision>
 *
 * @method static SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision> oneById(string $id)
 * @method static SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision> optionalById(string $id)
 * @method static SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision> manyById(string ...$ids)
 * @method static SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<SkillRevision, SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision>, SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision>, SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>, SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision>> historyFor(Skill $skill, int $limit)
 * @method static SkillRevisionResolver<array<string, SkillRevision>> currentForEach(list<Skill> $skills)
 * @method static SkillRevisionResolver<SkillRevision> numbered(Skill $skill, int $revision)
 * @method static SkillRevisionResolver<int> nextNumberFor(Skill $skill)
 */
class SkillRevisionResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SkillRevisionResolverMakers<T>
     */
    use SkillRevisionResolverMakers;

    /**
     * The skill's revisions, newest first.
     *
     * @return ScopedRecordSelection<SkillRevision, SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision>, SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision>, SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>, SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision>>
     */
    protected static function scopeHistoryFor(Skill $skill, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSkill($skill)->newestRevisionFirst()->limit($limit));
    }

    /**
     * The current revision of each of these skills, by skill id, in one query; a skill without one is left out.
     *
     * @param  list<Skill>  $skills
     * @return SkillRevisionResolver<array<string, SkillRevision>>
     */
    protected static function scopeCurrentForEach(array $skills): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCurrentForEach($query, $skills));
    }

    /**
     * @param  JournalBuilder<SkillRevision>  $query
     * @param  list<Skill>  $skills
     * @return array<string, SkillRevision>
     */
    private static function readCurrentForEach(JournalBuilder $query, array $skills): array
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
    protected static function scopeNumbered(Skill $skill, int $revision): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNumbered($query, $skill, $revision));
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
    protected static function scopeNextNumberFor(Skill $skill): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextNumberFor($query, $skill));
    }

    /**
     * @param  JournalBuilder<SkillRevision>  $query
     */
    private static function readNextNumberFor(JournalBuilder $query, Skill $skill): int
    {
        return (int) $query->ofSkill($skill)->max('revision') + 1;
    }
}
