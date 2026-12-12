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
    public function __construct(private DriverRunStore $runs) {}

    public function callsAfter(string $token, int $number): array
    {
        $calls = $this->runs->openRunWithToken($token)
            ->map(static fn (DriverRun $run): array => $run->hookCallsAfter($number));

        return $calls->getOrElse([]);
    }
}
