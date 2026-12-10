<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use App\Skills\Events\SkillRead;
use App\States\Contracts\Events\Event;

/**
 * Makes the mark of a skill read.
 *
 * @extends ChatMarkFactory<SkillRead, SkillReadMark>
 *
 * @deprecated
 */
final class SkillReadMarkFactory extends ChatMarkFactory
{
    /**
     * @param  SkillRead  $event
     */
    public function make(Event $event): SkillReadMark
    {
        return new SkillReadMark($event);
    }
}
