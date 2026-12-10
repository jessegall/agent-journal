<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\HookCallStage;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Resolvers\Exceptions\StackMissing;
use App\States\Concerns\ResolvesTargetStacks;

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
