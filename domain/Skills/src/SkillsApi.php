<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Override;

/**
 * The reads of the skills for other domains.
 */
final readonly class SkillsApi implements Contracts\SkillsApi
{
    /**
     * @use AccessesResources<Skill, SkillResource, SkillFilters>
     */
    use AccessesResources;

    /**
     * The skills there are to read.
     *
     * @return ModelQuery<Skill>
     */
    private function records(): ModelQuery
    {
        return Skill::offeredQuery()->readable();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): SkillFilters
    {
        return SkillFilters::all();
    }
}
