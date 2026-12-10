<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\HookCallStage;
use App\Deprecated\Drivers\Hooks\CallStages\LockedCall;
use App\Deprecated\Resolvers\Exceptions\StackMissing;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;

/**
 * Locks the calling agent's stack row before anything else of the call is read or changed.
 *
 * @deprecated
 */
final readonly class LockStack implements Pipe
{
    use ResolvesTargetStacks;

    public function handle(HookCallStage $call): LockedCall
    {
        $target = $call->target;
        $missing = StackMissing::forTarget($target->description());
        $record = $this->lockedStackOf($target)->getOrThrow($missing);

        $record->assertOpen($target);

        return $call->locked($record);
    }
}
