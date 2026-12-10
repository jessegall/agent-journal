<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use App\Deprecated\States\Contracts\Events\Event;
use Domain\Chat\Events\RunPresentationChanged;

/**
 * Makes the mark of a run's presentation change.
 *
 * @extends ChatMarkFactory<RunPresentationChanged, ProcessMark>
 *
 * @deprecated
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
