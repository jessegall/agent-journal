<?php

declare(strict_types=1);

namespace App\Problems\Listeners;

use App\Access\Contracts\JournalAdmission;
use App\Bus\Contracts\Events\Listener;
use App\Http\Events\PageChanged;
use App\Messages\Events\MessageRead;
use App\Problems\Models\Problem;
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
