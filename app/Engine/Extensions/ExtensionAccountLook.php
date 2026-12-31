<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Git\RepositoryFetcher;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Looks at a link with the account it needs: none for a public repository, the one that can read it, or the one the
 * user picks when several can.
 */
final readonly class ExtensionAccountLook
{
    public function __construct(
        private ExtensionLook $look,
        private CommandBus $commands,
        private ExtensionFetchNotes $notes,
        private RemoteSettingsReader $remotes,
        private RepositoryFetcher $fetcher,
    ) {}

    /**
     * Keeps what the look gave, and notes it for the user.
     *
     * @param  string  $typed  the link as it was asked
     * @param  RepositoryLink  $link
     * @param  string  $actorId
     * @param  Option<string>  $version
     * @param  Option<string>  $asked
     * @param  Option<string>  $accountId  the account the user picked
     *
     * @throws RepositoryRefused
     */
    public function look(
        string $typed,
        RepositoryLink $link,
        string $actorId,
        Option $version = new None(),
        Option $asked = new None(),
        Option $accountId = new None(),
    ): void {
        $picked = $accountId->getOrElse(RemoteSettingsReader::ANYONE);

        try {
            $this->lookAs($link, $actorId, $actorId, $version, $asked, new Some($picked));

            return;
        } catch (RepositoryRefused $refused) {
            if ($accountId->isDefined()) {
                throw $refused;
            }
        }

        $accounts = $this->remotes->accountsFor($link->address->webAddress(), $actorId);
        $readers = array_values(array_filter($accounts, $this->canRead($link, $actorId, $asked, ?)));

        match (count($readers)) {
            0 => $this->notes->missing($actorId, $link, $asked, new Some($typed)),
            1 => $this->lookAs($link, $actorId, $actorId, $version, $asked, new Some($readers[0]->id)),
            default => $this->notes->choose($actorId, $link, $readers, $typed, $asked),
        };
    }

    /**
     * Keeps what one reader's look gave, and notes it for the one who asked.
     *
     * @param  RepositoryLink  $link
     * @param  string  $actorId  who asked
     * @param  string  $readerId  whose accounts read the repository
     * @param  Option<string>  $version
     * @param  Option<string>  $asked
     * @param  Option<string>  $accountId
     * @return void
     *
     * @throws RepositoryRefused
     */
    public function lookAs(
        RepositoryLink $link,
        string $actorId,
        string $readerId,
        Option $version = new None(),
        Option $asked = new None(),
        Option $accountId = new None(),
    ): void {
        $run = $this->notes->runOf($actorId, $asked);
        $command = $this->look->lookAt($link, $readerId, $version, $accountId, $run);

        if ($this->notes->isStopped($actorId, $asked)) {
            return;
        }

        $kept = $this->commands->dispatch($command);

        $this->notes->found($actorId, $link, $kept->id, $asked);
    }

    /**
     * Whether the account may read the repository, asked by its tags alone.
     *
     * @param  RepositoryLink  $link
     * @param  string  $actorId
     * @param  Option<string>  $asked
     * @param  RemoteAccount  $account
     * @return bool
     */
    private function canRead(RepositoryLink $link, string $actorId, Option $asked, RemoteAccount $account): bool
    {
        $run = $this->notes->runOf($actorId, $asked);

        return $this->fetcher->isReadableBy($link->address, $actorId, new Some($account->id), $run);
    }
}
