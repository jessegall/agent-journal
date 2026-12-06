<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\ConditionTree;
use App\Skills\Data\SkillRecipient;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\StoredSkill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current revision of every unretired stored skill visible in this environment, read in two queries.
 *
 * @extends DelegatingResolver<Collection<int, StoredSkill>>
 */
#[Scoped]
final class StoredSkillsResolver extends DelegatingResolver
{
    private const int MOST_SKILLS = 1_000;

    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->storedSkills(...));
    }

    /**
     * @return Collection<int, StoredSkill>
     */
    private function storedSkills(ConditionTree $conditions): Collection
    {
        $skills = SkillResolver::withScope($this->activeSkills(...))->many()->resolve();
        $revisions = $this->currentRevisionsOf($skills);
        $revised = $skills->filter(fn (Skill $skill) => $revisions->has($skill->id));

        return $revised->map(fn (Skill $skill) => self::storedSkillOf($skill, $revisions[$skill->id], $conditions))
            ->values();
    }

    private static function storedSkillOf(Skill $skill, SkillRevision $revision, ConditionTree $conditions): StoredSkill
    {
        return new StoredSkill($skill->key, $revision, $revision->conditionThrough($conditions));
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
