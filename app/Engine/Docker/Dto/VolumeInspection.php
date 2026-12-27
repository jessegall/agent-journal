<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\Concerns\DropsUnreportedValues;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Options\Option;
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
     * The id its owner gave the volume, by its label.
     *
     * @return Option<string>
     */
    public function storageId(): Option
    {
        return Option::fromArraysValue($this->labels, VolumeLabel::Storage->value);
    }

    /**
     * The id of the installation of the journal that made the volume, by its label.
     *
     * @return Option<string>
     */
    public function installationId(): Option
    {
        return Option::fromArraysValue($this->labels, VolumeLabel::Installation->value);
    }

    /**
     * Whether the volume was made for the purpose, by its label.
     */
    public function hasPurpose(string $purpose): bool
    {
        return $this->hasLabels([VolumeLabel::Purpose->value => $purpose]);
    }

    /**
     * Whether the volume carries the label of the installation.
     */
    public function isOfInstallation(string $installationId): bool
    {
        return $this->hasLabels([VolumeLabel::Installation->value => $installationId]);
    }
}
