<?php

declare(strict_types=1);

namespace App\Agents\Commands\SaveHookCall;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;
use App\Drivers\Support\Storage\Data\RecordedReply;
use App\Drivers\Support\Storage\Data\RecordedStepList;
use App\Support\Inputs\Data\HookIdentity;

/**
 * Consumes the waiting messages a hook's reply delivered and records the call with its reply and steps, linked to its
 * stack, so a retry of the hook gets the same bytes. Only answering a hook runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(SaveHookCallHandler::class)]
final readonly class SaveHookCallCommand extends AgentCommand
{
    /**
     * @param  list<string>  $waitingMessageIds
     */
    public function __construct(
        public string $stackId,
        public string $agentId,
        public string $sessionId,
        public string $hookId,
        public array $waitingMessageIds,
        public RecordedReply $reply,
        public RecordedStepList $steps,
        public string $inputDigest,
        public int|null $contextPercent = null,
    ) {}

    /**
     * The hook the call answered.
     */
    public function hook(): HookIdentity
    {
        return new HookIdentity($this->agentId, $this->sessionId, $this->hookId, $this->inputDigest, $this->contextPercent);
    }
}
