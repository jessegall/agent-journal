<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Extensions\Events\ExtensionFetchChanged;
use App\Engine\Extensions\ExtensionFetchNotes;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notes that the user ended a look, once the request for it holds.
 */
final readonly class NoteStoppedExtensionLookup implements Job
{
    public function __construct(
        public string $actorId,
        public string $asked,
    ) {}

    public function handle(ExtensionFetchNotes $notes, Dispatcher $events): void
    {
        $notes->stop($this->actorId, $this->asked);

        $events->dispatch(new ExtensionFetchChanged($this->actorId));
    }
}
