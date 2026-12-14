<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * What a container was created with, as Docker reports it: its image, command, working folder and labels.
 */
final class ReportedConfig extends JournalDto
{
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

    /**
     * Leaves out what Docker reports as null, such as the command of a container that runs only its image's entrypoint, so
     * the value takes its empty default.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return array_filter($properties, self::isReported(...));
    }

    /**
     * Whether Docker reported a value.
     */
    private static function isReported(mixed $value): bool
    {
        return $value !== null;
    }
}
