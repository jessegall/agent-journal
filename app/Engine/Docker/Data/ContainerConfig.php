<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Docker\Dtos\ContainerStart;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use stdClass;
use App\Engine\Docker\Data\HostConfig;

/**
 * The body of a container create request, in the Engine API's names.
 *
 * @deprecated
 */
final class ContainerConfig extends Data
{
    /**
     * @param  list<string>  $command
     * @param  list<string>  $environment  each variable as NAME=value
     * @param  stdClass  $labels  an object, so no labels still go out as {}
     */
    public function __construct(
        #[MapOutputName('Image')]
        public readonly string $image,
        #[MapOutputName('Cmd')]
        public readonly array $command,
        #[MapOutputName('Env')]
        public readonly array $environment,
        #[MapOutputName('Labels')]
        public readonly stdClass $labels,
        #[MapOutputName('WorkingDir')]
        public readonly string $workingFolder,
        #[MapOutputName('HostConfig')]
        public readonly HostConfig $hostConfig,
    ) {}

    public static function fromStart(ContainerStart $start): self
    {
        $labels = (object) $start->labels;
        $hostConfig = HostConfig::fromStart($start);

        return new self(
            $start->image,
            $start->command,
            $start->environmentEntries(),
            $labels,
            (string) $start->workingFolder,
            $hostConfig,
        );
    }
}
