<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Extensions\Commands\EndExtensionLookup\EndExtensionLookupCommand;
use App\Engine\Extensions\ExtensionAccountLook;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  Option<string>  $account  the account the user picked, or the one an update reads with
     * @param  Option<string>  $readsAs  whose accounts read the repository, when not the one who asked
     */
    public function __construct(
        public readonly string $link,
        public readonly string $actorId,
        public readonly Option $version = new None(),
        public readonly Option $asked = new None(),
        public readonly Option $account = new None(),
        public readonly Option $readsAs = new None(),
    ) {}

    /**
     * Keeps the version at the link; a look that breaks off for any reason counts as nothing found.
     */
    public function handle(ExtensionAccountLook $look, CommandBus $commands, ExtensionFetchNotes $notes): void
    {
        foreach (RepositoryLink::read($this->link) as $link) {
            try {
                $this->lookAt($link, $look);
            } catch (Throwable $error) {
                // A stopped look loses its container midway, which is no failure.
                if (! $notes->isStopped($this->actorId, $this->asked)) {
                    report($error);

                    $notes->missing($this->actorId, $link, $this->asked, new Some($this->link));
                }
            }

            // A command raises it, as only what a command sends reaches the open pages.
            $commands->dispatch(new EndExtensionLookupCommand($this->actorId));
        }
    }

    /**
     * Looks as whoever the version was read with for an update, else as the one who asked.
     */
    private function lookAt(RepositoryLink $link, ExtensionAccountLook $look): void
    {
        foreach ($this->readsAs as $reader) {
            $look->lookAs($link, $this->actorId, $reader, $this->version, $this->asked, $this->account);

            return;
        }

        $look->look($this->link, $link, $this->actorId, $this->version, $this->asked, $this->account);
    }

    /**
     * Ends a look whose worker was lost, which a retry reports, and has the page show it.
     */
    public function failed(): void
    {
        foreach (RepositoryLink::read($this->link) as $link) {
            app(ExtensionFetchNotes::class)->missing($this->actorId, $link, $this->asked, new Some($this->link));

            app(CommandBus::class)->dispatch(new EndExtensionLookupCommand($this->actorId));
        }
    }
}
