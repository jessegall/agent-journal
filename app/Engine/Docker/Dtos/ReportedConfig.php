<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * What a container was created with, as Docker reports it: its image, command, working folder and labels.
 *
 * @deprecated
 */
final class ReportedConfig extends Dto
{
    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $labels  the container's own and those its image carries
     */
    public function __construct(
        #[MapInputName('Image')]
        public readonly string $image,
        #[MapInputName('Cmd')]
        public readonly array $command = [],
        #[MapInputName('WorkingDir')]
        public readonly string $workingFolder = '',
        #[MapInputName('Labels')]
        public readonly array $labels = [],
    ) {}
}
