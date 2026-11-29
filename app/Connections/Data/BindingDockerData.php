<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Values\BindingDocker;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * The Docker daemon a relay's presence report names (client.DockerReport): its id, the relay's probe generation and
 * the capabilities it proved.
 */
final class BindingDockerData extends Data
{
    /**
     * The most capabilities one report names.
     */
    public const int CAPABILITIES_MAXIMUM = 16;

    /**
     * @param  list<string>  $capabilities
     */
    public function __construct(
        #[Max(128)]
        public readonly string $daemonId,
        #[Min(1)]
        public readonly int $bootGeneration,
        #[Max(self::CAPABILITIES_MAXIMUM)]
        public readonly array $capabilities,
    ) {}

    public function docker(): BindingDocker
    {
        return new BindingDocker(
            $this->daemonId,
            $this->bootGeneration,
            array_values(array_map(strval(...), array_slice($this->capabilities, 0, self::CAPABILITIES_MAXIMUM))),
        );
    }
}
