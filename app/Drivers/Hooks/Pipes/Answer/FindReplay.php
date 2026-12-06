<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Exceptions\HookDigestChanged;
use App\Resolvers\Drivers\HookCallResolver;
use App\Support\Resolver\Attributes\Resolver;
use Closure;

/**
 * Answers a call answered before with its recorded reply, under the stack lock and before the rest of the pipeline
 * runs; the same call id with other input is refused. A new call runs on through the rest.
 */
final readonly class FindReplay implements Pipe
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private HookCallResolver $call,

    ) {}

    /**
     * @param  Closure(LockedCall): DriverReply  $next
     *
     * @throws HookDigestChanged
     */
    public function handle(LockedCall $locked, Closure $next): DriverReply
    {
        $identity = $locked->call->identity;
        $found = $this->call->forHookId($identity->hookId)->optional()->resolve();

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
