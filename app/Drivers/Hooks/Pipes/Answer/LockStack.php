<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\HookCallStage;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * Locks the calling agent's stack row before anything else of the call is read or changed.
 */
final readonly class LockStack implements Pipe
{
    /**
     * @param  AgentStackRecordResolver<AgentStackRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentStackRecordResolver $record,

    ) {}

    public function handle(HookCallStage $call): LockedCall
    {
        return $call->locked($this->record->openFor($call->target)->locked()->resolve());
    }
}
