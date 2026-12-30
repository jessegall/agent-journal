<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Extensions\Events\ExtensionFetchChanged;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\ExtensionLook;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Fetches an extension from its link and keeps what the look at it gave.
 */
#[Tries(1)]
final class FetchExtension implements Job, ShouldQueue
{
    public string $connection = 'long';

    /**
     * @param  string  $link
     * @param  string  $actorId
     * @param  Option<string>  $version  a tag or a commit
     * @param  Option<string>  $asked
     */
    public function __construct(
        public readonly string $link,
        public readonly string $actorId,
        public readonly Option $version = new None(),
        public readonly Option $asked = new None(),
    ) {}

    /**
     * Keeps the version at the link; a look that breaks off for any reason counts as nothing found.
     */
    public function handle(
        ExtensionLook $look,
        CommandBus $commands,
        ExtensionFetchNotes $notes,
        Dispatcher $events,
    ): void {
        foreach (RepositoryLink::read($this->link) as $link) {
            try {
                $command = $look->lookAt($link, $this->actorId, $this->version);
                $version = $commands->dispatch($command);

                $notes->found($this->actorId, $link, $version->id, $this->asked);
            } catch (Throwable $error) {
                report($error);

                $notes->missing($this->actorId, $link, $this->asked);
            }

            $events->dispatch(new ExtensionFetchChanged($this->actorId));
        }
    }

    /**
     * Ends a look whose worker was lost, which a retry reports, and has the page show it.
     */
    public function failed(): void
    {
        foreach (RepositoryLink::read($this->link) as $link) {
            app(ExtensionFetchNotes::class)->missing($this->actorId, $link, $this->asked);

            app(Dispatcher::class)->dispatch(new ExtensionFetchChanged($this->actorId));
        }
    }
}
