<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use Domain\Chat\Events\RunPresentationChanged;
use App\States\Contracts\Events\Event;

/**
 * Makes the mark of a run's presentation change.
 *
 * @extends ChatMarkFactory<RunPresentationChanged, ProcessMark>
 */
final class ProcessMarkFactory extends ChatMarkFactory
{
    /**
     * @param  RunPresentationChanged  $event
     */
    public function make(Event $event): ProcessMark
    {
        return new ProcessMark($event);
    }
}
