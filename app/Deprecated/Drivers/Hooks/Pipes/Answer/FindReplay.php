<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\LockedCall;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\Exceptions\HookDigestChanged;
use Closure;

/**
 * Answers a call answered before with its recorded reply, under the stack lock and before the rest of the pipeline
 * runs; the same call id with other input is refused. A new call runs on through the rest.
 *
 * @deprecated
 */
final readonly class FindReplay implements Pipe
{
    /**
     * @param  Closure(LockedCall): DriverReply  $next
     *
     * @throws HookDigestChanged
     */
    public function handle(LockedCall $locked, Closure $next): DriverReply
    {
        $identity = $locked->call->identity;
        $found = $locked->record->recordedHookCall($identity->hookId);

        if ($found->isEmpty()) {
            return $next($locked);
        }

        $recorded = $found->get();

        if (! $recorded->isSameCallAs($identity)) {
            throw HookDigestChanged::forCall($identity->hookId);
        }

        return DriverReply::fromRecorded($recorded->answer);
    }
}
