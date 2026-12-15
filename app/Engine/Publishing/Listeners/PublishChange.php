<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the publish of the changed files to the agents after a change of what agents get.
 */
final readonly class PublishChange
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Queues the job, so the request that changed something does not wait for it.
     */
    public function handle(BusMessage $event): void
    {
        $this->jobs->dispatch(new PublishAgentFilesAutomatically());
    }
}
