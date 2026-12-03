<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use App\Data\Validation\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * A container as the Engine API inspects it: its id, its state and the mounts Docker made for it.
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
        public readonly ContainerConfig $config,
        #[MapInputName('Mounts')]
        public readonly array $mounts = [],
    ) {}

    /**
     * Whether the container carries the label with this value.
     */
    public function hasLabel(string $key, string $value): bool
    {
        return ($this->config->labels[$key] ?? null) === $value;
    }
}
