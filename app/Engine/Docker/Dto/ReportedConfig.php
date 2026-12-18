<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\Concerns\DropsUnreportedValues;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  Option<string>  $workingFolder  none when the container keeps its image's folder
     * @param  array<string, string>  $labels  the container's own and those its image carries
     */
    public function __construct(
        #[MapInputName('Image')]
        public readonly string $image,
        #[MapInputName('Cmd')]
        public readonly array $command = [],
        #[MapInputName('WorkingDir')]
        public readonly Option $workingFolder = new None(),
        #[MapInputName('Labels')]
        public readonly array $labels = [],
    ) {}
}
