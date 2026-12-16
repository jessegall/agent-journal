<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Support\ContainerDescriptor;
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
     * @param  string  $imageDigest  the id of the image the container runs, whatever tag it was started by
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
        public readonly string $imageDigest = '',
    ) {}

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
     * Whether the container is still what it was asked to be when it was made: the digest it carries matches what
     * Docker reports of it now.
     */
    public function isUnchangedSinceStart(): bool
    {
        $digest = $this->config->labels[ContainerDescriptor::LABEL] ?? null;

        return $digest !== null && $this->matchesStart($digest);
    }

    /**
     * Whether the container runs the exact image the start asks for and is still what the start describes; a label that
     * matches on other bytes is no match.
     */
    public function matchesImageAndStart(ContainerStart $wanted): bool
    {
        return $this->imageDigest === $wanted->image && $this->matchesStart($wanted->digest());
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
