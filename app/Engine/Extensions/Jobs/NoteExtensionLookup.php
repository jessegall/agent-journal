<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Extensions\Events\ExtensionFetchChanged;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\Some;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notes that a look at a link was asked for, once the request for it holds.
 */
final readonly class NoteExtensionLookup implements Job
{
    public function __construct(
        public string $link,
        public string $actorId,
        public string $asked,
    ) {}

    public function handle(ExtensionFetchNotes $notes, Dispatcher $events): void
    {
        foreach (RepositoryLink::read($this->link) as $link) {
            $notes->looking($this->actorId, $link, new Some($this->asked));

            $events->dispatch(new ExtensionFetchChanged($this->actorId));
        }
    }
}
