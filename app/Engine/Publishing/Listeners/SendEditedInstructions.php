<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Sessions\Events\FileChangesRecorded;

/**
 * Looks at the files of an agent again once it changed a file they can come from, which nearly no edit does.
 */
final readonly class SendEditedInstructions
{
    public function __construct(private PublishChange $publish, private CompareChange $compare) {}

    /**
     * Does what a change of the journal's own instructions does, for the agent that changed the files.
     */
    public function handle(FileChangesRecorded $event): void
    {
        if (! $event->touchesInstructions) {
            return;
        }

        $this->publish->handle($event);
        $this->compare->handle($event);
    }
}
