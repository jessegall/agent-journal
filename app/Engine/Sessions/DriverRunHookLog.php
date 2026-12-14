<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Override;

/**
 * The hook calls stored for driver runs.
 */
final readonly class DriverRunHookLog implements HookLog
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function callsAfter(string $token, int $number): array
    {
        $run = $this->runs->openRunWithToken($token);

        return $run->map(static fn (DriverRun $open): array => self::callsOf($open, $number))->getOrElse([]);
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
