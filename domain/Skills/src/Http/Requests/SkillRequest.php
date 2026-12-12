<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Skills\Models\Skill;
use Override;

/**
 * The request of a page about one skill.
 */
final class SkillRequest extends RecordRequest
{
    /**
     * The skill the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Skill
    {
        return Skill::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the skill's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'skill';
    }
}
