<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Publishing\AutomaticPublishing;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DebounceFor;

/**
 * Publishes a text somebody writes in once nothing was written for five minutes, so no agent gets half a sentence.
 */
#[DebounceFor(AutomaticPublishing::WRITING_SECONDS)]
final class PublishAfterWriting implements ShouldQueue
{
    use Queueable;

    /**
     * Publishes as any other change does.
     */
    public function handle(Dispatcher $jobs): void
    {
        $jobs->dispatch(new PublishAgentFilesAutomatically());
    }
}
