<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Sessions\Resources\DriverRunHookCallResource;

/**
 * The hook calls recorded for a run, which the run's driver reads while its program works in another process.
 */
interface HookLog
{
    /**
     * The calls of the run the token names that are numbered after the given number, in their order; none for a run
     * that is not there.
     *
     * @param  string  $token
     * @param  int  $number
     * @return list<DriverRunHookCallResource>
     */
    public function callsAfter(string $token, int $number): array;
}
