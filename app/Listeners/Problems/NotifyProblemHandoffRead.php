<?php

declare(strict_types=1);

namespace App\Listeners\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Contracts\Events\Listener;
use App\Events\Messages\MessageRead;
use App\Events\Web\PageChanged;
use App\Models\Problems\Problem;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Once the agent a problem was handed to reads that message, notifies the owner's pages, so the row moves from Sent to
 * looking at it; anyone else's read of it changes nothing.
 */
final readonly class NotifyProblemHandoffRead implements Listener
{
    public function __construct(private JournalAdmission $admission, private Dispatcher $events) {}

    public function handle(MessageRead $event): void
    {
        if (Problem::query()->handedTo($event->reader)->withMessage($event->messageId)->exists()) {
            $this->events->dispatch(new PageChanged([$this->admission->owner()->actorId()]));
        }
    }
}
