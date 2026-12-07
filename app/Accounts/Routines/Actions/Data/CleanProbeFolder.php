<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions\Data;

use App\Accounts\Routines\Data\ProbeInput;
use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class CleanProbeFolder extends Data implements RoutineData
{
    public function __construct(public readonly ProbeInput $probe, #[Ulid]
        public readonly string|null $folderEntryId = null) {}
}
