<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Exceptions\MountReportInvalid;
use App\Engine\Docker\Support\ContainerDescriptor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ExternalId;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * A container as the Engine API inspects it: its id, its state and the mounts Docker made for it.
 */
final class ContainerInspection extends JournalDto
{
    /**
     * @param  string  $id
     * @param  ContainerState  $state
     * @param  ReportedConfig  $config
     * @param  list<array<string, mixed>>  $mounts  each mount as Docker reports it
     * @param  Option<string>  $imageDigest  the id of the image the container runs, whatever tag it was started by
     * @param  array{Mounts?: list<array<string, mixed>>, Annotations?: array<string, string>}  $hostConfig
     */
    public function __construct(
        #[MapInputName('Id')]
        #[ExternalId('Docker')]
        public readonly string $id,
        #[MapInputName('State')]
        public readonly ContainerState $state,
        #[MapInputName('Config')]
        public readonly ReportedConfig $config,
        #[MapInputName('Mounts')]
        public readonly array $mounts = [],
        #[MapInputName('Image')]
        public readonly Option $imageDigest = new None(),
        #[MapInputName('HostConfig')]
        public readonly array $hostConfig = [],
    ) {}

    /**
     * Each mount as Docker reports it, with the folder inside its volume the container was configured to see; refused
     * for a target reported or configured twice.
     *
     * @return list<array<string, mixed>>
     */
    public function reportedMounts(): array
    {
        $found = [];

        foreach ($this->mounts as $mount) {
            $target = (string) ($mount['Destination'] ?? throw MountReportInvalid::field('Destination'));

            if (isset($found[$target])) {
                throw MountReportInvalid::ambiguousTarget($target);
            }

            $found[$target] = [...$mount, ...$this->subpathOf($target)];
        }

        return array_values($found);
    }

    /**
     * The container's annotations; none when it was made without any.
     *
     * @return array<string, string>
     */
    public function annotations(): array
    {
        return Option::fromValue($this->hostConfig['Annotations'] ?? null)->getOrElse([]);
    }

    /**
     * The folder inside its volume the mount at the target was configured to see; nothing when it sees the whole volume.
     *
     * @param  string  $target
     * @return array<string, string>
     */
    private function subpathOf(string $target): array
    {
        $configured = collect(Option::fromArraysValue($this->hostConfig, 'Mounts')->getOrElse([]))->where('Target', $target);

        if ($configured->count() > 1) {
            throw MountReportInvalid::ambiguousTarget($target);
        }

        return array_filter(['Subpath' => $configured->first()['VolumeOptions']['Subpath'] ?? null]);
    }

    /**
     * Whether the container is running.
     */
    public function isRunning(): bool
    {
        return $this->state->isRunning;
    }

    /**
     * When the container last started.
     */
    public function startedAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->state->startedAt);
    }

    /**
     * Whether the container is still what it was started with when it was made: the digest it carries matches what
     * Docker reports of it now.
     */
    public function isUnchangedSinceStart(): bool
    {
        $digest = $this->config->labels[ContainerDescriptor::LABEL] ?? null;

        return $digest !== null && $this->matchesStart($digest);
    }

    /**
     * Whether the container runs the exact image the start names and is still what the start describes; a label that
     * matches on other bytes is no match.
     */
    public function matchesImageAndStart(ContainerStart $wanted): bool
    {
        return $this->imageDigest->isSameAs(new Some($wanted->image)) && $this->matchesStart($wanted->digest());
    }

    /**
     * Whether the container is still what the digest describes.
     */
    public function matchesStart(string $digest): bool
    {
        return $this->hasLabel(ContainerDescriptor::LABEL, $digest)
            && ContainerDescriptor::ofInspection($this)->isDescribedBy($digest);
    }

    /**
     * Whether the container carries the label with this value.
     */
    public function hasLabel(string $key, string $value): bool
    {
        return ($this->config->labels[$key] ?? null) === $value;
    }
}
