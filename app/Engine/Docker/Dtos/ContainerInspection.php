<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use App\Engine\Docker\Support\ContainerDescriptor;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use App\Engine\Docker\Dtos\ContainerState;
use App\Engine\Docker\Dtos\ReportedConfig;

/**
 * A container as the Engine API inspects it: its id, its state and the mounts Docker made for it.
 *
 * @deprecated
 */
final class ContainerInspection extends Dto
{
    /**
     * @param  list<array<string, mixed>>  $mounts  each mount as Docker reports it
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
    ) {}

    public function isRunning(): bool
    {
        return $this->state->isRunning;
    }

    /**
     * Whether the container is still what it was asked to be when it was made: the digest it carries matches what
     * Docker reports of it now.
     */
    public function isAsStarted(): bool
    {
        $digest = $this->config->labels[ContainerDescriptor::LABEL] ?? null;

        return $digest !== null && $this->matchesStart($digest);
    }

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
