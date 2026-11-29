<?php

declare(strict_types=1);

namespace App\Listeners\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Contracts\Events\Listener;
use App\Events\Web\PageChanged;
use App\Problems\Contracts\ProblemTransitionEvent;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Once a problem or a preference change commits, notifies the owner's pages to read their Problems props again; the
 * signal is empty, so no problem's words travel with it.
 */
final readonly class NotifyProblemOwner implements Listener
{
    public function __construct(private JournalAdmission $admission, private Dispatcher $events) {}

    public function handle(ProblemTransitionEvent $event): void
    {
        $this->events->dispatch(new PageChanged([$this->admission->owner()->actorId()]));
    }
}
