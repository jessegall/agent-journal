<?php

declare(strict_types=1);

namespace App\Skills\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Skills\Models\Skill;
use Illuminate\Auth\Access\Response;

/**
 * Who may act on Skill records; the grant decides, and the handlers keep their own checks.
 */
final readonly class SkillPolicy implements Policy
{
    public static function model(): string
    {
        return Skill::class;
    }

    /**
     * Only the skill's owner retires it.
     */
    public function retireSkills(Actor $caller, Skill $skill): Response
    {
        if (! $skill->isOwnedBy(ActorReference::of($caller))) {
            return Response::deny('Only the skill\'s owner retires it.');
        }

        return Response::allow();
    }
}
