<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Every volume of the installation that needs a look.
 */
final class RecordUnusedVolumesData extends CommandData
{
    /**
     * @param  list<UnusedVolumeData>  $volumes
     */
    public function __construct(
        #[DataCollectionOf(UnusedVolumeData::class)]
        public readonly array $volumes,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<UnusedVolumeData>  $volumes
     * @return static
     */
    public static function new(array $volumes): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
