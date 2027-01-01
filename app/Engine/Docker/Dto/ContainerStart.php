<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Concerns\MergesEnvironment;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Docker\Support\ContainerDescriptor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * What a new container is started from: its image, the name it runs under, the command it runs, its environment, the
 * extra host names it resolves and what is mounted into it.
 */
final class ContainerStart extends JournalDto
{
    use MergesEnvironment;

    /**
     * The label of a container started for one piece of work, which removes it at its end.
     */
    public const string TEMPORARY_LABEL = 'journal.temporary';

    /**
     * The label of a container that runs an actor's driver, holding the actor's id.
     */
    public const string ACTOR_LABEL = 'journal.actor';

    /**
     * The label of a container that only checks an image for a few seconds; no page lists it or shows its log.
     */
    public const string PROBE_LABEL = 'journal.check';

    /**
     * The label that says what a container is for, one of the purposes.
     */
    public const string PURPOSE_LABEL = 'journal.purpose';

    /**
     * The annotation with the addresses the container may reach besides HTTPS, such as "203.0.113.7:22". The script beside
     * the agents' Docker daemon, installer/helm/journal/files/lib/agents-network.sh, opens them for this container alone.
     */
    public const string OPEN_ADDRESSES_ANNOTATION = 'journal.open-addresses';

    /**
     * @param  string  $image
     * @param  string  $name
     * @param  list<string>  $command
     * @param  EnvironmentVariableBag  $environment
     * @param  array<string, string>  $hosts  each host name with the address it resolves to
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $labels  what the container is for, so it can be found by it again
     * @param  Option<string>  $workingFolder  where the command starts, or the image's own when none is given
     * @param  Option<ContainerLimit>  $limit
     * @param  bool  $isOffline
     * @param  bool  $hasBoundedLogs  whether Docker keeps at most a small log of what it printed
     * @param  bool  $runsDocker  whether the container runs a rootless Docker daemon of its own
     * @param  Option<string>  $networkOf  the container whose network it shares, or its own network when none
     * @param  list<string>  $groups  the groups its user joins beside its own
     * @param  bool  $isIsolated  whether it may write to nothing but a small /tmp and holds no rights
     * @param  array<string, string>  $annotations  what the container is allowed, which its image can never say itself
     * @param  int  $logMegabytesLimit  the most a bounded log keeps, of which the newest stays
     * @param  array<string, int>  $scratchFolders  the most megabytes of each folder kept in memory, by its path
     * @param  Option<string>  $user  who the command runs as, or the image's own user when none is given
     * @param  Option<non-empty-list<string>>  $entrypoint  what the command is given to, or the image's own when none
     */
    public function __construct(
        public readonly string $image,
        public readonly string $name,
        public readonly array $command,
        public readonly EnvironmentVariableBag $environment = new EnvironmentVariableBag(),
        public readonly array $hosts = [],
        public readonly array $mounts = [],
        public readonly array $labels = [],
        public readonly Option $workingFolder = new None(),
        public readonly Option $limit = new None(),
        public readonly bool $isOffline = false,
        public readonly bool $hasBoundedLogs = false,
        public readonly bool $runsDocker = false,
        public readonly Option $networkOf = new None(),
        public readonly array $groups = [],
        public readonly bool $isIsolated = false,
        public readonly array $annotations = [],
        public readonly int $logMegabytesLimit = 1,
        public readonly array $scratchFolders = [],
        public readonly Option $user = new None(),
        public readonly Option $entrypoint = new None(),
    ) {}

    /**
     * The digest of what the start names.
     */
    public function digest(): string
    {
        return ContainerDescriptor::ofStart($this)->digest();
    }

    /**
     * A container that runs its image's own command once, from the root folder, under a name of its own.
     *
     * @param  string  $image
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @return self
     */
    public static function shortLived(string $image, EnvironmentVariableBag $environment, array $mounts): self
    {
        $name = Str::afterLast(Str::before($image, '@'), '/');
        $name = Str::slug($name).'-'.Str::lower((string) Str::ulid());

        return new self(
            image: $image,
            name: $name,
            command: [],
            environment: $environment,
            mounts: $mounts,
            workingFolder: new Some('/'),
        );
    }

    /**
     * The same start, its labels carrying the digest of what it names, so a later look at the container shows
     * whether it is still that.
     */
    public function withDigestLabel(): self
    {
        $labels = [
            ...$this->labels,
            ContainerDescriptor::LABEL => $this->digest(),
        ];

        return clone ($this, ['labels' => $labels]);
    }

    /**
     * The same start under the name, so it can be found and removed by it.
     */
    public function named(string $name): self
    {
        return clone ($this, ['name' => $name]);
    }

    /**
     * The same start with the command, given to the entrypoint of the image as its arguments.
     *
     * @param  non-empty-list<string>  $command
     * @return self
     */
    public function withCommand(array $command): self
    {
        return clone ($this, ['command' => $command]);
    }

    /**
     * The same start with its command given to these words in place of the image's entrypoint.
     *
     * @param  non-empty-list<string>  $entrypoint
     * @return self
     */
    public function withEntrypoint(array $entrypoint): self
    {
        return clone ($this, ['entrypoint' => new Some($entrypoint)]);
    }

    /**
     * The same start with one more environment variable.
     */
    public function withEnvironmentEntry(string $name, #[\SensitiveParameter] string $value): self
    {
        $environment = $this->environment->with($name, $value);

        return clone ($this, ['environment' => $environment]);
    }

    /**
     * The same start with more labels.
     *
     * @param  array<string, string>  $labels
     * @return self
     */
    public function withLabels(array $labels): self
    {
        return clone ($this, ['labels' => [...$this->labels, ...$labels]]);
    }

    /**
     * The same start without the labels of these names.
     */
    public function withoutLabels(string ...$names): self
    {
        return clone ($this, ['labels' => array_diff_key($this->labels, array_flip($names))]);
    }

    /**
     * The same start with a label that says what the container is for.
     */
    public function withPurpose(ContainerPurpose $purpose): self
    {
        return $this->withLabels([self::PURPOSE_LABEL => $purpose->value]);
    }

    /**
     * The same start with one more annotation.
     */
    public function withAnnotation(string $name, string $value): self
    {
        $annotations = [
            ...$this->annotations,
            $name => $value,
        ];

        return clone ($this, ['annotations' => $annotations]);
    }

    /**
     * The same start for one piece of work that removes the container at its end; a short task unless its purpose says
     * more.
     */
    public function asTemporary(): self
    {
        $labels = [
            self::PURPOSE_LABEL => ContainerPurpose::Task->value,
            ...$this->labels,
            self::TEMPORARY_LABEL => 'yes',
        ];

        return clone ($this, ['labels' => $labels]);
    }

    /**
     * The same start run as the user, whatever user its image names.
     */
    public function asUser(string $user): self
    {
        return clone ($this, ['user' => new Some($user)]);
    }

    /**
     * The same start without any network, for work that only reads and writes its own folders.
     */
    public function withoutNetwork(): self
    {
        return clone ($this, ['isOffline' => true]);
    }

    /**
     * The same start on the network of another container, so it reaches what that one reaches, its loopback included.
     */
    public function sharingNetworkOf(string $containerId): self
    {
        return clone ($this, ['networkOf' => new Some($containerId)]);
    }

    /**
     * The start of a container that runs a rootless Docker daemon of its own, on the network of another container.
     */
    public function asDockerDaemonOn(string $containerId): self
    {
        return clone ($this->withPurpose(ContainerPurpose::Docker), [
            'runsDocker' => true,
            'networkOf' => new Some($containerId),
        ]);
    }

    /**
     * The start with its user also in the group.
     */
    public function withGroup(string $group): self
    {
        return clone ($this, ['groups' => [...$this->groups, $group]]);
    }

    /**
     * The same start for a check of an image: no network, and a small log, so a check that prints without end fills
     * nothing.
     */
    public function asProbe(): self
    {
        $labels = [
            ...$this->labels,
            self::PROBE_LABEL => 'yes',
        ];

        return clone ($this, [
            'isOffline' => true,
            'hasBoundedLogs' => true,
            'labels' => $labels,
        ]);
    }

    /**
     * The same start with at most the limit; without one it takes what the machine has.
     *
     * @param  Option<ContainerLimit>  $limit
     * @return self
     */
    public function limitedTo(Option $limit): self
    {
        return clone ($this, ['limit' => $limit]);
    }

    /**
     * The same start for a program that reads what it is not to trust: no network, no rights, nothing to write to but a
     * small /tmp, a small log and at most the limit.
     */
    public function isolatedWithin(ContainerLimit $limit): self
    {
        return clone ($this, [
            'isIsolated' => true,
            'isOffline' => true,
            'hasBoundedLogs' => true,
            'limit' => new Some($limit),
        ]);
    }

    /**
     * The same start with a bounded log that keeps up to the megabytes, for a program that prints a long answer.
     */
    public function withLogOf(int $megabytes): self
    {
        return clone ($this, [
            'hasBoundedLogs' => true,
            'logMegabytesLimit' => $megabytes,
        ]);
    }

    /**
     * The same start with a folder that is kept in memory and holds at most the megabytes.
     */
    public function withScratch(string $folder, int $megabytes): self
    {
        $folders = [
            ...$this->scratchFolders,
            $folder => $megabytes,
        ];

        return clone ($this, ['scratchFolders' => $folders]);
    }

    /**
     * The same start with host names that resolve to the given addresses.
     *
     * @param  array<string, string>  $hosts
     * @return self
     */
    public function withHosts(array $hosts): self
    {
        return clone ($this, ['hosts' => [...$this->hosts, ...$hosts]]);
    }

    /**
     * The same start with one more mount.
     */
    public function withMount(Mount $mount): self
    {
        return clone ($this, ['mounts' => [...$this->mounts, $mount]]);
    }

    /**
     * Each environment variable as NAME=value.
     *
     * @return list<string>
     */
    public function environmentEntries(): array
    {
        return $this->environment->entries();
    }

    /**
     * Each extra host as name:address.
     *
     * @return list<string>
     */
    public function hostEntries(): array
    {
        return self::joined($this->hosts, ':');
    }

    /**
     * Each name joined to its value by the separator.
     *
     * @param  array<string, string>  $values
     * @param  string  $separator
     * @return list<string>
     */
    private static function joined(array $values, string $separator): array
    {
        return array_map(fn (string $name) => $name.$separator.$values[$name], array_keys($values));
    }
}
