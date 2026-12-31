<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\ExtensionFetchNote;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Git\Dto\FetchRun;
use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps for each user how their last look at a link stands, for an hour: which request was asked last, and apart from
 * it what each request gave, so one that ends late never takes the place of a newer one.
 */
final readonly class ExtensionFetchNotes
{
    private const int SECONDS_KEPT = 3600;

    /**
     * The start of the name of a look's containers, after the image they are of.
     */
    private const string CONTAINER_NAME = 'journal-plugin-git-stage-';

    private const int NAME_DIGEST_LENGTH = 26;

    /**
     * How long a look may go without an answer before it counts as broken off.
     */
    private const int SECONDS_LOOKING = 900;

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
        if ($this->isStopped($actorId, $asked)) {
            $this->cache->forget(self::latestKeyOf($actorId));

            return;
        }

        $note = $this->noteOf(ExtensionFetchState::Looking, $link, asked: $asked);

        $this->cache->put(self::latestKeyOf($actorId), self::stored($note), self::SECONDS_KEPT);
    }

    /**
     * Ends the look the user asked for under this id: nothing of it is kept, also what it gives later.
     */
    public function stop(string $actorId, string $asked): void
    {
        $this->cache->put(self::stoppedKeyOf($actorId, $asked), true, self::SECONDS_KEPT);

        $this->cache->forget(self::keyOf($actorId, new Some($asked)));

        $latest = $this->cache->get(self::latestKeyOf($actorId));

        if ($latest !== null && $latest['asked'] === $asked) {
            $this->cache->forget(self::latestKeyOf($actorId));
        }
    }

    /**
     * Whether the user ended this look.
     *
     * @param  string  $actorId
     * @param  Option<string>  $asked
     * @return bool
     */
    public function isStopped(string $actorId, Option $asked = new None()): bool
    {
        return $asked
            ->filter(fn (string $id): bool => $this->cache->has(self::stoppedKeyOf($actorId, $id)))
            ->isDefined();
    }

    /**
     * How the containers of a look are named and stopped; none for a look without an id, which nothing stops.
     *
     * @param  string  $actorId
     * @param  Option<string>  $asked
     * @return Option<FetchRun>
     */
    public function runOf(string $actorId, Option $asked = new None()): Option
    {
        foreach ($asked as $id) {
            return new Some($this->runFor($actorId, $id));
        }

        return new None();
    }

    /**
     * The containers and stop check for one requested look.
     */
    private function runFor(string $actorId, string $asked): FetchRun
    {
        $containerName = self::containerNameOf($actorId, $asked);

        return new FetchRun($containerName, fn (): bool => ! $this->isStopped($actorId, new Some($asked)));
    }

    /**
     * The name of the containers of the user's look.
     */
    public static function containerNameOf(string $actorId, string $asked): string
    {
        $digest = hash('sha256', "{$actorId} {$asked}");

        return self::CONTAINER_NAME.substr($digest, 0, self::NAME_DIGEST_LENGTH);
    }

    /**
     * Notes that several accounts can read the link, so the user has to pick one.
     *
     * @param  string  $actorId
     * @param  RepositoryLink  $link
     * @param  list<RemoteAccount>  $choices
     * @param  string  $typed  the link as it was asked
     * @param  Option<string>  $asked
     */
    public function choose(
        string $actorId,
        RepositoryLink $link,
        array $choices,
        string $typed,
        Option $asked = new None(),
    ): void {
        $listed = array_map(
            static fn (RemoteAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'login' => $account->login,
            ],
            $choices,
        );

        $note = $this->noteOf(
            ExtensionFetchState::Choose,
            $link,
            choices: $listed,
            asked: $asked,
            typed: new Some($typed),
        );

        $this->keep($actorId, $note);
    }

    /**
     * Notes that nothing was found at the link, with the accounts it was tried with.
     *
     * @param  string  $actorId
     * @param  RepositoryLink  $link
     * @param  Option<string>  $asked
     * @param  Option<string>  $typed  the link as it was asked
     */
    public function missing(
        string $actorId,
        RepositoryLink $link,
        Option $asked = new None(),
        Option $typed = new None(),
    ): void {
        $accounts = $this->remotes->accountNamesFor($link->address->webAddress(), $actorId);
        $note = $this->noteOf(ExtensionFetchState::Missing, $link, $accounts, asked: $asked, typed: $typed);

        $this->keep($actorId, $note);
    }

    /**
     * Notes the version the link led to.
     *
     * @param  string  $actorId
     * @param  RepositoryLink  $link
     * @param  string  $versionId
     * @param  Option<string>  $asked
     */
    public function found(string $actorId, RepositoryLink $link, string $versionId, Option $asked = new None()): void
    {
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
        $latest = $this->cache->get(self::latestKeyOf($actorId));

        if ($latest === null) {
            return new None();
        }

        $asked = Option::fromValue($latest['asked']);
        $stored = $this->cache->get(self::keyOf($actorId, $asked)) ?? $latest;

        $isBrokenOff = $stored['state'] === ExtensionFetchState::Looking->value
            && $stored['at'] < now()->getTimestamp() - self::SECONDS_LOOKING;

        return new Some(new ExtensionFetchNote(
            $this->fetchState($isBrokenOff, $stored),
            $stored['repository'],
            $stored['host'],
            $stored['accounts'],
            $stored['choices'],
            Option::fromValue($stored['versionId']),
            Option::fromValue($stored['asked']),
            Option::fromValue($stored['link']),
        ));
    }

    /**
     * The note on the link.
     *
     * @param  ExtensionFetchState  $state
     * @param  RepositoryLink  $link
     * @param  list<string>  $accounts
     * @param  list<array{id: string, name: string, login: string}>  $choices
     * @param  Option<string>  $versionId
     * @param  Option<string>  $asked
     * @param  Option<string>  $typed
     * @return ExtensionFetchNote
     */
    private function noteOf(
        ExtensionFetchState $state,
        RepositoryLink $link,
        array $accounts = [],
        array $choices = [],
        Option $versionId = new None(),
        Option $asked = new None(),
        Option $typed = new None(),
    ): ExtensionFetchNote {
        $address = $link->address;

        return new ExtensionFetchNote(
            $state,
            $address->fullName(),
            $address->host,
            $accounts,
            $choices,
            $versionId,
            $asked,
            $typed,
        );
    }

    /**
     * Keeps what one request gave under its own id, and names it the last one when none is named yet.
     */
    private function keep(string $actorId, ExtensionFetchNote $note): void
    {
        if ($this->isStopped($actorId, $note->asked)) {
            return;
        }

        $stored = self::stored($note);

        $this->cache->put(self::keyOf($actorId, $note->asked), $stored, self::SECONDS_KEPT);

        $this->cache->add(self::latestKeyOf($actorId), $stored, self::SECONDS_KEPT);
    }

    /**
     * The note as plain values, which the cache holds, with when it was made.
     *
     * @param  ExtensionFetchNote  $note
     * @return array{state: string, repository: string, host: string, accounts: list<string>,
     *     versionId: ?string, asked: ?string, link: ?string, choices: list<array<string, string>>, at: int}
     */
    private static function stored(ExtensionFetchNote $note): array
    {
        return [
            'state' => $note->state->value,
            'repository' => $note->repository,
            'host' => $note->host,
            'accounts' => $note->accounts,
            'versionId' => $note->versionId->getOrElse(null),
            'asked' => $note->asked->getOrElse(null),
            'link' => $note->link->getOrElse(null),
            'choices' => $note->choices,
            'at' => now()->getTimestamp(),
        ];
    }

    /**
     * The cache key of the user's latest fetch.
     */
    private static function latestKeyOf(string $actorId): string
    {
        return "extensions.look.{$actorId}";
    }

    /**
     * The cache key that says the user ended a look.
     */
    private static function stoppedKeyOf(string $actorId, string $asked): string
    {
        return "extensions.fetch-stopped.{$actorId}.{$asked}";
    }

    /**
     * @param  string  $actorId
     * @param  Option<string>  $asked
     * @return string
     */
    private static function keyOf(string $actorId, Option $asked = new None()): string
    {
        return self::latestKeyOf($actorId).'.'.$asked->getOrElse('unnamed');
    }

    /**
     * The state of the fetch, missing when it was broken off.
     *
     * @param  bool  $isBrokenOff
     * @param  array<string, mixed>  $stored
     * @return ExtensionFetchState
     */
    private function fetchState(bool $isBrokenOff, array $stored): ExtensionFetchState
    {
        if ($isBrokenOff) {
            return ExtensionFetchState::Missing;
        }

        return ExtensionFetchState::from($stored['state']);
    }
}
