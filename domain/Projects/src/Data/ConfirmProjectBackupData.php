<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\BackupDisk;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * Where a finished backup lies, its digest, the reference of the sealed key that opens it and where it lies.
 */
final class ConfirmProjectBackupData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $location,
        #[Filled]
        public readonly string $digest,
        #[Filled]
        public readonly string $keyReference,
        public readonly BackupDisk $disk,
    ) {}
}
