<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a skill.
 */
interface SkillEvent extends BusMessage
{
    /**
     * The id of the skill the event is about.
     */
    public string $skillId { get; }
}
