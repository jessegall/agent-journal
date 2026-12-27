<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Skills\Models\Skill;

/**
 * Something happened to a skill.
 */
#[PlacedIn(Skill::class, 'skillId')]
interface SkillEvent extends BusMessage
{
    /**
     * The id of the skill the event is about.
     */
    public string $skillId { get; }
}
