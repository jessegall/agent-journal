<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\RemoteSettingsSource;
use Domain\Projects\Dto\ProjectSource;

/**
 * Reads how Git reaches the remote of a repository for an actor: the settings the domains give it, in the variables Git
 * reads settings from.
 */
final readonly class RemoteSettingsReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The settings to read the one remote for the actor; none for one that anybody reads.
     */
    public function environmentForRemote(string $remote, string $actorId): EnvironmentVariableBag
    {
        $settings = [];

        foreach ($this->sources() as $source) {
            $settings = [...$settings, ...$source->settingsForRemote($remote, $actorId)];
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
     * Where a new project is cloned from: the address on the web of a remote on a connected server or written for SSH, and
     * any other as it is written.
     */
    public function cloneAddressFor(string $remote, string $actorId): string
    {
        return $this->connectedAddressOf($remote, $actorId)->getOrElse(ProjectSource::webAddressOf($remote));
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
