<?php

declare(strict_types=1);

namespace App\Skills;

use App\Resolvers\Skills\SkillResolver;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\Repositories\Support\SkillContextReader;
use App\Support\Eloquent\JournalBuilder;
use Illuminate\Support\Collection;

/**
 * The current revision of every unretired stored skill visible in this environment, read in two queries.
 */
final readonly class StoredSkillSource
{
    private const int MOST_SKILLS = 1_000;

    public function __construct(
        private ConditionTree $conditions,
    ) {}

    /**
     * @return array<int, StoredSkill>
     */
    public function skills(): array
    {
        $skills = SkillResolver::withScope($this->activeSkills(...))->many()->resolve();
        $revisions = $this->currentRevisionsOf($skills);
        $revised = $skills->filter(fn (Skill $skill) => $revisions->has($skill->id));

        return $revised
            ->map(fn (Skill $skill) => $this->storedSkillOf($skill, $revisions[$skill->id]))
            ->values()
            ->all();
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
        $query->visibleIn(SkillContextReader::ENVIRONMENT)->unretired()->inKeyOrder()->limit(self::MOST_SKILLS);
    }

    /**
     * The revision each skill holds now, by skill id; a skill without one is left out.
     *
     * @param  Collection<int, Skill>  $skills
     * @return Collection<string, SkillRevision>
     */
    private function currentRevisionsOf(Collection $skills): Collection
    {
        $currentIds = $skills->map(fn (Skill $skill) => $skill->current_revision_id)->filter()->values()->all();
        $revisions = SkillRevisionResolver::manyById(...$currentIds)->resolve();

        return $revisions->keyBy('skill_id');
    }
}
