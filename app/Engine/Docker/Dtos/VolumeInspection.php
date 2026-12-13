<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * What Docker says about a volume.
 */
final class VolumeInspection extends JournalDto
{
    /**
     * @param  array<string, string>  $labels
     */
    public function __construct(
        #[MapInputName('Name')]
        public readonly string $name,
        #[MapInputName('CreatedAt')]
        public readonly string $createdAt,
        #[MapInputName('Labels')]
        public readonly array $labels = [],
    ) {}

    /**
     * Whether the volume carries each of the labels with its value.
     *
     * @param  array<string, string>  $labels
     * @return bool
     */
    public function hasLabels(array $labels): bool
    {
        return array_diff_assoc($labels, $this->labels) === [];
    }
}
