<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Override;

/**
 * The hook calls a driver recorded for its run, found by the run's token.
 */
final readonly class RunHookLog implements HookLog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function callsAfter(string $token, int $number): array
    {
        return DriverRun::query()->withToken($token)->option()->map(self::callsOf(?, $number))->getOrElse([]);
    }

    /**
     * The hook calls the run recorded after the one with the number.
     *
     * @param  DriverRun  $run
     * @param  int  $number
     * @return list<DriverRunHookCallResource>
     */
    private static function callsOf(DriverRun $run, int $number): array
    {
        return $run->getHookCallsAfter($number)->map->asResource()->values()->all();
    }
}
