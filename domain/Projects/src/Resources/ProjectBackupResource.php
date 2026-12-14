<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use Domain\Projects\Enums\BackupDisk;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One backup of a project's files; its location and digest are there once it was written.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectBackupResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  Option<string>  $location
     * @param  Option<string>  $digest
     * @param  BackupDisk  $disk
     * @param  bool  $isRestoreTested
     * @param  Option<string>  $restoreFault
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $storageId,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $location,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $digest,
        public readonly BackupDisk $disk,
        public readonly bool $isRestoreTested,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $restoreFault,
    ) {}
}
