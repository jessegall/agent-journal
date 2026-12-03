<?php

declare(strict_types=1);

namespace App\Docker\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

/**
 * A container as the Engine API inspects it: its id, its state and the mounts Docker made for it.
 */
final class ContainerInspectionData extends Data
{
    /**
     * @param  list<array<string, mixed>>  $mounts  each mount as Docker reports it
     */
    public function __construct(
        #[MapInputName('Id')]
        public readonly string $id,
        #[MapInputName('State')]
        public readonly ContainerStateData $state,
        #[MapInputName('Mounts')]
        public readonly array $mounts = [],
    ) {}
}
