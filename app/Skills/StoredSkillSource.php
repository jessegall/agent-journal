<?php

declare(strict_types=1);

namespace App\Skills;

use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\Repositories\Support\SkillContextReader;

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
     * @return list<StoredSkill>
     */
    public function skills(): array
    {
        $skills = Skill::findActiveIn(SkillContextReader::ENVIRONMENT, self::MOST_SKILLS);
        $revisions = SkillRevision::findCurrentOfEach($skills);

        $revised = array_filter($skills, fn (Skill $skill) => array_key_exists($skill->id, $revisions));
        $storedSkills = array_map(fn (Skill $skill) => $this->storedSkillOf($skill, $revisions[$skill->id]), $revised);

        return array_values($storedSkills);
    }

    private function storedSkillOf(Skill $skill, SkillRevision $revision): StoredSkill
    {
        return new StoredSkill($skill->key, $revision, $revision->conditionThrough($this->conditions));
    }
}
