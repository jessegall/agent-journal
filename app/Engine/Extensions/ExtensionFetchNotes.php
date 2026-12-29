<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\ExtensionFetchNote;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps for each user how their last look at a link stands, for an hour.
 */
final readonly class ExtensionFetchNotes
{
    private const int SECONDS_KEPT = 3600;

    public function __construct(
        private Repository $cache,
        private RemoteSettingsReader $remotes,
    ) {}

    /**
     * Notes that the link is being looked at.
     *
     * @param  string  $actorId
     * @param  RepositoryLink  $link
     * @param  Option<string>  $asked
     */
    public function looking(string $actorId, RepositoryLink $link, Option $asked = new None()): void
    {
        $this->keep($actorId, $this->noteOf(ExtensionFetchState::Looking, $link, asked: $asked));
    }

    /**
     * Notes that nothing was found at the link, with the accounts it was tried with, unless a later look was asked for.
     *
     * @param  string  $actorId
     * @param  RepositoryLink  $link
     * @param  Option<string>  $asked
     */
    public function missing(string $actorId, RepositoryLink $link, Option $asked = new None()): void
    {
        if ($this->isOvertaken($actorId, $asked)) {
            return;
        }

        $accounts = $this->remotes->accountNamesFor($link->address->webAddress(), $actorId);

        $this->keep($actorId, $this->noteOf(ExtensionFetchState::Missing, $link, $accounts, asked: $asked));
    }

    /**
     * Notes the version the link led to, unless a later look was asked for.
     *
     * @param  string  $actorId
     * @param  RepositoryLink  $link
     * @param  string  $versionId
     * @param  Option<string>  $asked
     */
    public function found(string $actorId, RepositoryLink $link, string $versionId, Option $asked = new None()): void
    {
        if ($this->isOvertaken($actorId, $asked)) {
            return;
        }

        $note = $this->noteOf(ExtensionFetchState::Found, $link, versionId: new Some($versionId), asked: $asked);

        $this->keep($actorId, $note);
    }

    /**
     * The last look of the user; none when they asked for none lately.
     *
     * @param  string  $actorId
     * @return Option<ExtensionFetchNote>
     */
    public function of(string $actorId): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($actorId)))
            ->map(static fn (array $stored): ExtensionFetchNote => new ExtensionFetchNote(
                ExtensionFetchState::from($stored['state']),
                $stored['repository'],
                $stored['host'],
                $stored['accounts'],
                Option::fromValue($stored['versionId']),
                Option::fromValue($stored['asked'] ?? null),
            ));
    }

    /**
     * The note on the link.
     *
     * @param  ExtensionFetchState  $state
     * @param  RepositoryLink  $link
     * @param  list<string>  $accounts
     * @param  Option<string>  $versionId
     * @param  Option<string>  $asked
     * @return ExtensionFetchNote
     */
    private function noteOf(
        ExtensionFetchState $state,
        RepositoryLink $link,
        array $accounts = [],
        Option $versionId = new None(),
        Option $asked = new None(),
    ): ExtensionFetchNote {
        $address = $link->address;

        return new ExtensionFetchNote(
            $state,
            $address->fullName(),
            $address->host,
            $accounts,
            $versionId,
            $asked,
        );
    }

    /**
     * Keeps the note as plain values, which the cache holds.
     */
    private function keep(string $actorId, ExtensionFetchNote $note): void
    {
        $this->cache->put(self::keyOf($actorId), [
            'state' => $note->state->value,
            'repository' => $note->repository,
            'host' => $note->host,
            'accounts' => $note->accounts,
            'versionId' => $note->versionId->getOrElse(null),
            'asked' => $note->asked->getOrElse(null),
        ], self::SECONDS_KEPT);
    }

    /**
     * Whether the user asked for another look since the one of this id.
     *
     * @param  string  $actorId
     * @param  Option<string>  $asked
     * @return bool
     */
    private function isOvertaken(string $actorId, Option $asked = new None()): bool
    {
        $latest = $this->of($actorId)->flatMap(static fn (ExtensionFetchNote $note): Option => $note->asked);

        return $latest->isDefined() && $latest->getOrElse(null) !== $asked->getOrElse(null);
    }

    /**
     * @param  string  $actorId
     * @return string
     */
    private static function keyOf(string $actorId): string
    {
        return "extensions.fetch.{$actorId}";
    }
}
