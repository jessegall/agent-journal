<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Docker\Data\VolumeInspectionData;
use Domain\Projects\Enums\StorageOperationStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * How far a piece of work on storage came, and how it ended: in plain words, with the volume it made when it made one.
 */
final class UpdateStorageOperationData extends JournalData
{
    /**
     * @param  StorageOperationStatus  $status
     * @param  int  $progress
     * @param  string  $outcome
     * @param  Option<VolumeInspectionData>  $volume
     */
    public function __construct(
        public readonly StorageOperationStatus $status,
        public readonly int $progress,
        #[Present]
        public readonly string $outcome,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $volume,
    ) {}
}
