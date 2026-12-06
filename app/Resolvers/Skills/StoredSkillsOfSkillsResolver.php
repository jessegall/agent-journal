<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\ConditionTree;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\StoredSkill;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The stored skill of each skill given, at the revision it holds now; a skill without one is left out.
 *
 * @extends AbstractResolver<Collection<int, StoredSkill>>
 */
#[Scoped]
final class StoredSkillsOfSkillsResolver extends AbstractResolver
{
    /**
     * @param  Collection<int, Skill>  $skills
     */
    private function __construct(
        private readonly Collection $skills,
        private readonly ConditionTree $conditions,
    ) {}

    /**
     * @param  Collection<int, Skill>  $skills
     */
    public static function forSkills(Collection $skills): self
    {
        return self::construct(skills: $skills);
    }

    /**
     * @return Collection<int, StoredSkill>
     */
    protected function resolveValue(): Collection
    {
        $currentIds = $this->skills->pluck('current_revision_id')->filter()->values()->all();
        $revisions = SkillRevisionResolver::collection(...$currentIds)->resolve()->keyBy('skill_id');
        $revised = $this->skills->filter(fn (Skill $skill) => $revisions->has($skill->id));

        return $revised->map(fn (Skill $skill) => $this->storedSkillOf($skill, $revisions[$skill->id]))->values();
    }

    private function storedSkillOf(Skill $skill, SkillRevision $revision): StoredSkill
    {
        return new StoredSkill($skill->key, $revision, $revision->conditionThrough($this->conditions));
    }
}
