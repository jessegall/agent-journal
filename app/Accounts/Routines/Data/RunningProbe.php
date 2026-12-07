<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class RunningProbe extends Data implements RoutineData
{
    public function __construct(
        public readonly ProbeInput $probe,
        public readonly ContainerReference $container,
        #[Ulid]
        public readonly string $folderEntryId,
        public readonly string $deadlineAt,
    ) {}

    public function deadline(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->deadlineAt);
    }
}
