<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\ConditionTree;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\StoredSkill;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Contracts\CollectionResolver;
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
     * @param  SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>  $revisionsResolver
     */
    private function __construct(
        private readonly Collection $skills,
        private readonly ConditionTree $conditions,
        #[Resolver(factory: self::revisionsResolverOf(...))]
        private readonly SkillRevisionResolver&CollectionResolver $revisionsResolver,
    ) {}

    /**
     * @return Collection<int, StoredSkill>
     */
    protected function resolveValue(): Collection
    {
        $revisions = $this->revisionsResolver->resolve()->keyBy('skill_id');
        $revised = $this->skills->filter(fn (Skill $skill) => $revisions->has($skill->id));

        return $revised->map(fn (Skill $skill) => $this->storedSkillOf($skill, $revisions[$skill->id]))->values();
    }

    private function storedSkillOf(Skill $skill, SkillRevision $revision): StoredSkill
    {
        return new StoredSkill($skill->key, $revision, $revision->conditionThrough($this->conditions));
    }

    /**
     * @param  Collection<int, Skill>  $skills
     * @return SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>
     */
    private static function revisionsResolverOf(Collection $skills): SkillRevisionResolver&CollectionResolver
    {
        $currentIds = $skills->pluck('current_revision_id')->filter()->values()->all();

        return SkillRevisionResolver::manyById(...$currentIds);
    }
}
