<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use App\Docker\Exceptions\MountsRefused;
use App\Docker\Support\ContainerDescriptor;
use Spatie\LaravelData\Dto;

/**
 * What a new container is started from: its image, the name it runs under, the command it runs, its environment, the
 * extra host names it resolves and what is mounted into it.
 */
final class ContainerStart extends Dto
{
    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     * @param  array<string, string>  $hosts  each host name with the address it resolves to
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $labels  what the container is for, so it can be found by it again
     * @param  string|null  $workingFolder  where the command starts, or the image's own when none is given
     */
    public function __construct(
        public readonly string $image,
        public readonly string $name,
        public readonly array $command,
        public readonly array $environment = [],
        public readonly array $hosts = [],
        public readonly array $mounts = [],
        public readonly array $labels = [],
        public readonly string|null $workingFolder = null,
        public readonly ContainerLimit|null $limit = null,
    ) {}

    public function digest(): string
    {
        return ContainerDescriptor::ofStart($this)->digest();
    }

    /**
     * The same start, its labels carrying the digest of what it asks for, so a later look at the container shows
     * whether it is still that.
     */
    public function described(): self
    {
        $labels = [
            ...$this->labels,
            ContainerDescriptor::LABEL => $this->digest(),
        ];

        return clone ($this, ['labels' => $labels]);
    }

    public function withEnvironmentEntry(string $name, #[\SensitiveParameter] string $value): self
    {
        $environment = [
            ...$this->environment,
            $name => $value,
        ];

        return clone ($this, ['environment' => $environment]);
    }

    /** @param array<string, string> $labels */
    public function withLabels(array $labels): self
    {
        return clone ($this, ['labels' => [...$this->labels, ...$labels]]);
    }

    /**
     * The same start under another name, running another command, with one more mount: a kept driver's generation.
     *
     * @param  list<string>  $command
     */
    public function asKeptDriver(string $name, array $command, Mount $mount): self
    {
        return clone ($this, ['name' => $name, 'command' => $command, 'mounts' => [...$this->mounts, $mount]]);
    }

    public function assertMounts(Container $container, ContainerInspection $inspection): void
    {
        if (! $this->hasMatchingMounts($inspection)) {
            throw MountsRefused::forContainer($container->name);
        }
    }

    /**
     * Each environment variable as NAME=value.
     *
     * @return list<string>
     */
    public function environmentEntries(): array
    {
        return self::joined($this->environment, '=');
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
     * @param  array<string, string>  $values
     * @return list<string>
     */
    private static function joined(array $values, string $separator): array
    {
        return array_map(fn (string $name) => $name.$separator.$values[$name], array_keys($values));
    }

    private function hasMatchingMounts(ContainerInspection $inspection): bool
    {
        $reported = $inspection->mounts;
        $matches = array_all($this->mounts, fn (Mount $mount) => array_any($reported, $mount->isReportedAs(...)));

        return count($reported) === count($this->mounts) && $matches;
    }
}
