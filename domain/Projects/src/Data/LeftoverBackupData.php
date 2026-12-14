<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\Projects\Models\ProjectBackup;

/**
 * The facts of a backup of a deleted project that are needed to find and restore it: where it lies, its digest, the
 * reference of its sealed key, its disk and whether a restore of it was tested.
 */
final class LeftoverBackupData extends JournalData
{
    public function __construct(
        public readonly string $location,
        public readonly string $digest,
        public readonly string $keyReference,
        public readonly string $disk,
        public readonly bool $isRestoreTested,
        public readonly CarbonImmutable $madeAt,
    ) {}

    /**
     * The facts of the backup kept once its project is deleted.
     */
    public static function fromProjectBackup(ProjectBackup $backup): self
    {
        return self::from([
            'location' => $backup->location->get(),
            'digest' => $backup->digest->get(),
            'keyReference' => $backup->key_reference->get(),
            'disk' => $backup->disk->value,
            'isRestoreTested' => $backup->is_restore_tested,
            'madeAt' => $backup->created_at?->toImmutable(),
        ]);
    }
}
