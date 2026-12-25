<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\VolumeInspection;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The facts worth keeping about a volume the journal made.
 */
final class VolumeInspectionData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $createdAt
     * @param  array<string, string>  $labels  none on a volume that was made without them
     */
    public function __construct(
        public readonly string $name,
        public readonly string $createdAt,
        #[Present]
        public readonly array $labels,
    ) {}

    /**
     * The facts Docker sent about the volume.
     */
    public static function fromVolumeInspection(VolumeInspection $volume): self
    {
        return new self($volume->name, $volume->createdAt, $volume->labels);
    }
}
