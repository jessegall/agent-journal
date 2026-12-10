<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Skills\Models\SkillRevision;
use App\Deprecated\Skills\StoredSkill;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * The stored skill of each skill given, at the revision it holds now; a skill without one is left out.
 *
 * @extends AbstractResolver<Collection<int, StoredSkill>>
 *
 * @deprecated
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
        EloquentCollection::make($this->skills->all())->load('currentRevision');
        $revised = $this->skills->filter(static fn (Skill $skill) => $skill->currentRevision !== null);

        return $revised->map(fn (Skill $skill) => $this->storedSkillOf($skill, self::currentRevisionOf($skill)))->values();
    }

    private function storedSkillOf(Skill $skill, SkillRevision $revision): StoredSkill
    {
        return new StoredSkill($skill->key, $revision, $revision->conditionThrough($this->conditions));
    }

    private static function currentRevisionOf(Skill $skill): SkillRevision
    {
        $skill->assertHasRevision();

        return $skill->currentRevision;
    }
}
