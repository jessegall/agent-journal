<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dtos\Concerns\DropsUnreportedValues;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * What a container was created with, as Docker reports it: its image, command, working folder and labels.
 */
final class ReportedConfig extends JournalDto
{
    use DropsUnreportedValues;

    /**
     * @param  string  $image
     * @param  list<string>  $command
     * @param  string  $workingFolder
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
