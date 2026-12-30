<?php

declare(strict_types=1);

namespace App\Engine\Git;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads how Git reaches the remote of a repository for an actor: the settings the domains give it, in the variables Git
 * reads settings from.
 */
#[Scoped]
final readonly class RemoteSettingsReader
{
    /**
     * The account that stands for reading without a login.
     */
    public const string ANYONE = 'anyone';

    public function __construct(private Journal $journal) {}

    /**
     * The settings to read the one remote for the actor; none for one that anybody reads.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @param  Option<string>  $accountId  the one account to read with, or ANYONE; every account of the actor without it
     * @return EnvironmentVariableBag
     */
    public function environmentForRemote(
        string $remote,
        string $actorId,
        Option $accountId = new None(),
    ): EnvironmentVariableBag {
        $settings = [];

        foreach ($this->sources() as $source) {
            $settings = [...$settings, ...$source->settingsForRemote($remote, $actorId, $accountId)];
        }

        return self::environmentOf($settings);
    }

    /**
     * The address on the web of a remote on a server the actor connected; none for one elsewhere.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @return Option<string>
     */
    public function connectedAddressOf(string $remote, string $actorId): Option
    {
        foreach ($this->sources() as $source) {
            $address = $source->addressOf($remote, $actorId);

            if ($address->isDefined()) {
                return $address;
            }
        }

        return new None();
    }

    /**
     * The names of the accounts the remote is read with for the actor; empty for one that anybody reads.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @return list<string>
     */
    public function accountNamesFor(string $remote, string $actorId): array
    {
        $names = [];

        foreach ($this->sources() as $source) {
            $names = [...$names, ...$source->accountNamesFor($remote, $actorId)];
        }

        return $names;
    }

    /**
     * The accounts of the actor the remote can be tried with.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @return list<RemoteAccount>
     */
    public function accountsFor(string $remote, string $actorId): array
    {
        $accounts = [];

        foreach ($this->sources() as $source) {
            $accounts = [...$accounts, ...$source->accountsFor($remote, $actorId)];
        }

        return $accounts;
    }

    /**
     * The address of the page where a user connects an account; none while no domain knows accounts.
     *
     * @return Option<string>
     */
    public function accountsAddress(): Option
    {
        foreach ($this->sources() as $source) {
            return new Some($source->accountsAddress());
        }

        return new None();
    }

    /**
     * What the domains know of remotes.
     *
     * @return list<RemoteSettingsSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(RemoteSettingsSource::class)->make();
    }

    /**
     * The settings in the variables Git reads them from; empty without settings.
     *
     * @param  array<string, string>  $settings
     * @return EnvironmentVariableBag
     */
    private static function environmentOf(array $settings): EnvironmentVariableBag
    {
        $environment = new EnvironmentVariableBag();

        if ($settings === []) {
            return $environment;
        }

        foreach (array_keys($settings) as $number => $name) {
            $environment = $environment
                ->with("GIT_CONFIG_KEY_{$number}", $name)
                ->with("GIT_CONFIG_VALUE_{$number}", $settings[$name]);
        }

        return $environment->with('GIT_CONFIG_COUNT', (string) count($settings));
    }
}
