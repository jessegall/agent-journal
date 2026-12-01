<?php

declare(strict_types=1);

namespace App\Sessions\States;

use App\Access\Contracts\OperationPolicy;
use App\Contracts\Events\Event;
use App\Sessions\Contracts\SessionFact;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\UniqueState;
use App\States\StartPayloads\SessionStart;
use App\Support\Decisions\Decision;
use App\Support\Inputs\FileEditRequested;
use App\Support\Inputs\ToolRequested;
use App\Values\AgentText;
use App\Values\Operation;

/**
 * The bottom of every stack: a file change or tool call passes only when the agent's policy grants it.
 */
#[StateType('core.ready', schemaVersion: 1)]
class ReadyState extends AgentState implements UniqueState
{
    private readonly string $sessionId;

    public function __construct(SessionStart $start, private readonly OperationPolicy $policy)
    {
        $this->sessionId = $start->target->sessionId;
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->sessionId;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    // ----------[ Hooks ]----------

    public function onToolRequested(ToolRequested $input): Decision
    {
        return $this->decide([$input->operation]);
    }

    public function onFileEdit(FileEditRequested $input): Decision
    {
        return $this->decide($input->changes->operations());
    }

    // ----------[ Internals ]----------

    /**
     * Passes the call when the policy grants every operation of it, else refuses it with the first refusal's reason.
     *
     * @param  list<Operation>  $operations
     */
    private function decide(array $operations): Decision
    {
        foreach ($operations as $operation) {
            $decision = $this->policy->assess($operation);

            if (! $decision->isAllowed) {
                return Decision::deny(AgentText::of('core.access.refused', ['reason' => $decision->reason]));
            }
        }

        return Decision::delegate();
    }
}
