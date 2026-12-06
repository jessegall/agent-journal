<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\HookCallStage;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Locks the calling agent's stack row before anything else of the call is read or changed.
 */
final readonly class LockStack implements Pipe
{
    public function __construct(#[Resolver(lock: true)]
        private AgentStackRecordResolver $agentStackRecordResolver) {}

    public function handle(HookCallStage $call): LockedCall
    {
        return $call->locked($this->agentStackRecordResolver->openFor($call->target)->resolve());
    }
}
