<?php

declare(strict_types=1);

namespace App\Engine\Projects\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;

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
}
