<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\StoredContainerStart;
use Spatie\LaravelData\Data;

final class ProbePlan extends Data implements RoutineData
{
    public function __construct(
        public readonly ProbeInput $probe,
        public readonly StoredContainerStart $start,
        public readonly string $folderEntryId,
    ) {}
}
