<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\HookCallStage;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Resolvers\Agents\LockedStackResolver;
use App\Resolvers\Exceptions\StackMissing;

/**
 * Locks the calling agent's stack row before anything else of the call is read or changed.
 */
final readonly class LockStack implements Pipe
{
    public function handle(HookCallStage $call): LockedCall
    {
        $target = $call->target;
        $missing = StackMissing::forTarget($target->description());
        $record = LockedStackResolver::forTarget($target)->resolve()->getOrThrow($missing);

        $record->assertOpen($target);

        return $call->locked($record);
    }
}
