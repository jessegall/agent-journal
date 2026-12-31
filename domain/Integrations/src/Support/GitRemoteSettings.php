<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Git\RemoteSettingsSource;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * Has the journal's own Git read GitHub and the connected Git servers through the relay, which signs in itself: for an
 * agent with the accounts it may use, and for a user with their own. The key it gets only reads, for a few minutes.
 */
final readonly class GitRemoteSettings implements RemoteSettingsSource
{
    private const string GITHUB_RELAY = '/git/github/';

    private const string SERVER_RELAY = '/git/server/';

    /**
     * How the name of a repository may end, which some servers need and others refuse.
     */
    private const string ENDING = '.git';

    /**
     * The name before the key in the login of Git; the relay reads the key alone.
     */
    private const string USERNAME = 'journal';

    public function __construct(
        private FetchKeyKeeper $keys,
        private WorkingRunReader $runs,
        private ConnectedServerSource $servers,
        private ActorResolver $actors,
        private GitAccountReader $accounts,
        private ServiceSwitchReader $switches,
        #[Config('journal.docker.journal_origin')]
        private string $journalOrigin,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingsForRemote(string $remote, string $actorId, Option $accountId = new None()): array
    {
        $actor = $this->actors->actorOf($actorId);

        foreach (RepositoryAddress::read($remote)->filter($this->isReachedBy($actor, ?)) as $address) {
            $key = $this->keys->issueFor($actorId, $address, $this->runFor($actor), $accountId);

            return $this->settingsOf($address, $key);
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(string $remote, string $actorId): Option
    {
        $servers = $this->serversOf($this->actors->actorOf($actorId));

        return RepositoryAddress::read($remote)
            ->flatMap(self::atServerAmong($servers, ?, $remote))
            ->map(self::writtenAs($remote, ?));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountNamesFor(string $remote, string $actorId): array
    {
        return array_map(self::nameOf(...), $this->reachingAccounts($remote, $actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountsFor(string $remote, string $actorId): array
    {
        return array_map(
            static fn (IntegrationAccount $account): RemoteAccount => new RemoteAccount(
                $account->id,
                $account->shortName(),
                $account->connectedLogin(),
            ),
            $this->reachingAccounts($remote, $actorId),
        );
    }

    /**
     * The accounts Git may sign in with for the remote.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @return list<IntegrationAccount>
     */
    private function reachingAccounts(string $remote, string $actorId): array
    {
        $actor = $this->actors->actorOf($actorId);

        foreach (RepositoryAddress::read($remote)->filter($this->isReachedBy($actor, ?)) as $address) {
            $subjects = $this->runFor($actor)->map(self::subjectsOf(...))->getOrElse([]);
            $caller = new ContainerCaller($actorId, $subjects, onlyRepository: new Some($address));

            return $this->accounts->accountsFor($caller, $address)->accounts;
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountsAddress(): string
    {
        return route('integrations.index');
    }

    /**
     * Whether the actor may reach the repository through the journal: at GitHub, and at a Git server they connected.
     * Nobody does at a service that is off for the whole journal.
     */
    private function isReachedBy(Actor $actor, RepositoryAddress $address): bool
    {
        if ($this->switches->refusalForRepository($address)->isDefined()) {
            return false;
        }

        if ($address->isAtGithub()) {
            return true;
        }

        return in_array($address->host, $this->serversOf($actor), true);
    }

    /**
     * The work the agent reads for; none for a user.
     *
     * @param  Actor  $actor
     * @return Option<DriverRunContract>
     */
    private function runFor(Actor $actor): Option
    {
        if (self::isUser($actor)) {
            return new None();
        }

        return $this->runOf($actor->actorId());
    }

    /**
     * The Git servers beside GitHub that the actor reaches with an account.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function serversOf(Actor $actor): array
    {
        if (! self::isUser($actor)) {
            return $this->serversOfAgent($actor->actorId(), $this->runOf($actor->actorId()));
        }

        return IntegrationAccount::query()
            ->onGitServers()
            ->forActor($actor->actorId())
            ->get()
            ->map(static fn (IntegrationAccount $account): string => $account->repositoryHost())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The Git servers the chats of the agent's run open to it.
     *
     * @param  string  $actorId
     * @param  Option<DriverRunContract>  $run
     * @return list<string>
     */
    private function serversOfAgent(string $actorId, Option $run = new None()): array
    {
        $subjects = $run->map(self::subjectsOf(...))->getOrElse([]);

        return $this->servers->serversFor($actorId, $subjects);
    }

    /**
     * The run the agent works in, or its last one.
     *
     * @param  string  $actorId
     * @return Option<DriverRunContract>
     */
    private function runOf(string $actorId): Option
    {
        return $this->runs->callingRun()->orElse($this->runs->lastRunOf($actorId));
    }

    /**
     * The settings that lead Git to the relay for the server of the repository, with the key it signs in with there.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $key
     * @return array<string, string>
     */
    private function settingsOf(RepositoryAddress $address, #[SensitiveParameter] string $key): array
    {
        $login = base64_encode(self::USERNAME.":{$key}");
        $path = $address->isAtGithub() ? self::GITHUB_RELAY : self::SERVER_RELAY."{$address->host}/";
        $relay = $this->journalOrigin.$path;

        return [
            "http.{$this->journalOrigin}/.extraHeader" => implode(' ', ['Authorization:', 'Basic', $login]),
            "url.{$relay}.insteadOf" => "https://{$address->host}/",
        ];
    }

    /**
     * The address on the one of the servers it is written for; none when it is for another, or could be for several. An
     * address of SSH does not say the port of the web, so there the name of the server alone counts.
     *
     * @param  list<string>  $servers
     * @param  RepositoryAddress  $address
     * @param  string  $remote  as it is written
     * @return Option<RepositoryAddress>
     */
    private static function atServerAmong(array $servers, RepositoryAddress $address, string $remote): Option
    {
        if (in_array($address->host, $servers, true)) {
            return new Some($address);
        }

        if (self::isWeb($remote)) {
            return new None();
        }

        $named = array_values(array_filter($servers, self::isNamedIn($address, ?)));

        if (count($named) !== 1) {
            return new None();
        }

        return RepositoryAddress::on($named[0], $address->fullName());
    }

    /**
     * What the run works on.
     *
     * @param  DriverRunContract  $run
     * @return list<string>
     */
    private static function subjectsOf(DriverRunContract $run): array
    {
        return $run->subjects();
    }

    /**
     * What its user calls the account.
     */
    private static function nameOf(IntegrationAccount $account): string
    {
        return $account->shortName();
    }

    /**
     * Whether the address names the server, which may have a port of its own.
     */
    private static function isNamedIn(RepositoryAddress $address, string $server): bool
    {
        return Str::before($server, ':') === $address->host;
    }

    /**
     * Whether the remote is written as an address of the web.
     */
    private static function isWeb(string $remote): bool
    {
        return preg_match('#^\s*https?://#i', $remote) === 1;
    }

    /**
     * The address on the web, with the ending the name of the repository has in the remote.
     */
    private static function writtenAs(string $remote, RepositoryAddress $address): string
    {
        if (str_ends_with(rtrim($remote, " /\n"), self::ENDING)) {
            return $address->webAddress().self::ENDING;
        }

        return $address->webAddress();
    }

    /**
     * Whether the actor is a user of the journal.
     */
    private static function isUser(Actor $actor): bool
    {
        return new UserActorType()->includes($actor);
    }
}
