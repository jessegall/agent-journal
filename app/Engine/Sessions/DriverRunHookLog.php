<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Sessions\Models\DriverRun;

/**
 * The hook calls stored for driver runs.
 */
final readonly class DriverRunHookLog implements HookLog
{
    public function callsAfter(string $token, int $number): array
    {
        $run = DriverRun::query()->withToken($token)->first();

        if ($run === null) {
            return [];
        }

        return $run->hookCallsAfter($number);
    }
}
