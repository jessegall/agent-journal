<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Requests;

use App\Http\Requests\WrittenTextRequest;
use Domain\Skills\Models\Skill;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one skill.
 */
#[Scoped]
class SkillRequest extends WrittenTextRequest
{
    /**
     * The skill the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Skill
    {
        return once(fn (): Skill => Skill::reachableQuery()->withRemoved()->findOrFail($this->recordId()));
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
