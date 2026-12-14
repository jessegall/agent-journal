<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dtos\Concerns\DropsUnreportedValues;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Enums\VolumePurpose;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * What Docker says about a volume.
 */
final class VolumeInspection extends JournalDto
{
    use DropsUnreportedValues;

    /**
     * @param  string  $name
     * @param  string  $createdAt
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

    /**
     * Whether the volume holds only what the journal makes again whenever it needs it, by the purpose on its label.
     */
    public function isRemakeable(): bool
    {
        $label = $this->labels[VolumeLabel::Purpose->value] ?? VolumePurpose::Repository->value;
        $purpose = VolumePurpose::tryFrom($label) ?? VolumePurpose::Repository;

        return $purpose->isRemakeable();
    }
}
