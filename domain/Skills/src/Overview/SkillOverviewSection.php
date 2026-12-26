<?php

declare(strict_types=1);

namespace Domain\Skills\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;
use Override;

/**
 * The skills an agent has to read first in its overview.
 */
final readonly class SkillOverviewSection implements OverviewSection
{
    public function __construct(private PinnedSkillReader $pinnedSkills) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('skills.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 200;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $requiredIds = $this->pinnedSkills->requiredSkillIdsOf($actor->actorId());
        $skills = Skill::query()->whereKey($requiredIds)->oldestNumberFirst()->get();

        return $skills->map(self::lineOf(...))->values()->all();
    }

    /**
     * The line that names the skill.
     */
    private static function lineOf(Skill $skill): string
    {
        return __('skills.overview.required_skill', [
            'number' => $skill->number,
            'skill' => $skill->name,
            'id' => $skill->id,
        ]);
    }
}
