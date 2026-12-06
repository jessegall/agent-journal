<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class SaveAgentUser extends Data implements RoutineData
{
    public function __construct(public readonly int $ownerId) {}
}
