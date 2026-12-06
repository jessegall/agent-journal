<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\ConditionTree;
use App\Skills\Data\SkillRecipient;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\StoredSkill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current revision of every unretired stored skill visible in this environment, read in two queries.
 *
 * @extends AbstractResolver<Collection<int, StoredSkill>>
 */
#[Scoped]
final class StoredSkillsResolver extends AbstractResolver
{
    private const int MOST_SKILLS = 1_000;

    private function __construct(private readonly ConditionTree $conditions) {}

    /**
     * @return Collection<int, StoredSkill>
     */
    protected function resolveValue(): Collection
    {
        $skills = SkillResolver::withScope($this->activeSkills(...))->many()->resolve();
        $revisions = $this->currentRevisionsOf($skills);
        $revised = $skills->filter(fn (Skill $skill) => $revisions->has($skill->id));

        return $revised->map(fn (Skill $skill) => $this->storedSkillOf($skill, $revisions[$skill->id]))
            ->values();
    }

    private function storedSkillOf(Skill $skill, SkillRevision $revision): StoredSkill
    {
        return new StoredSkill($skill->key, $revision, $revision->conditionThrough($this->conditions));
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    private function activeSkills(JournalBuilder $query): void
    {
        $query->visibleIn(SkillRecipient::ENVIRONMENT)->unretired()->inKeyOrder()->limit(self::MOST_SKILLS);
    }

    /**
     * The revision each skill holds now, by skill id; a skill without one is left out.
     *
     * @param  Collection<int, Skill>  $skills
     * @return Collection<string, SkillRevision>
     */
    private function currentRevisionsOf(Collection $skills): Collection
    {
        $currentIds = $skills->pluck('current_revision_id')->filter()->values()->all();

        return SkillRevisionResolver::manyById(...$currentIds)->resolve()->keyBy('skill_id');
    }
}
