<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\TextBeingWritten;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Jobs\PublishAfterWriting;
use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the publish of the changed files to the agents after a change of what agents get.
 */
final readonly class PublishChange
{
    public function __construct(private Dispatcher $jobs, private AutomaticPublishing $automatic) {}

    /**
     * Queues the job, so the request that changed something does not wait for it; after a text somebody is still writing it
     * waits for the last words.
     */
    public function handle(BusMessage $event): void
    {
        if ($event instanceof TextBeingWritten) {
            $this->automatic->recordWriting();

            PublishAfterWriting::dispatch();

            return;
        }

        $this->jobs->dispatch(new PublishAgentFilesAutomatically());
    }
}
