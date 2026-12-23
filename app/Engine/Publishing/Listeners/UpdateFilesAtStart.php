<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Jobs\UpdateStartedAgent;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the update of the files of an agent that starts in a terminal, while changes publish by themselves. A turn of a
 * worker gets them before it starts.
 */
final readonly class UpdateFilesAtStart
{
    public function __construct(private Dispatcher $jobs, private AutomaticPublishing $automatic) {}

    /**
     * Queues the job, so the start does not wait for it.
     */
    public function handle(DriverRunStarted $event): void
    {
        if ($event->type->isNot(DriverRunType::Turn) && $this->automatic->isOn()) {
            $this->jobs->dispatch(new UpdateStartedAgent($event->actorId));
        }
    }
}
