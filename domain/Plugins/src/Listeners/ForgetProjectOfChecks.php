<?php

declare(strict_types=1);

namespace Domain\Plugins\Listeners;

use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Projects\Events\ProjectDeleted;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Lets go of what the checker remembers of a project once the project is deleted.
 */
final readonly class ForgetProjectOfChecks
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Has what the checker remembers of the project deleted.
     */
    public function handle(ProjectDeleted $event): void
    {
        $this->jobs->dispatch(new DeleteCheckMemory($event->projectId));
    }
}
