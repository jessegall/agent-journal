<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;

final class ProbeNotice extends Data implements RoutineData
{
    public function __construct(#[ExternalId('Docker')]
        public readonly string $containerId) {}
}
