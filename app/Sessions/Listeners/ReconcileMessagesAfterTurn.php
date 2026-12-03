<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\Events\Listener;
use App\Messages\GrantedWorkDelivery;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Events\SessionTurnRecorded;

/**
 * Each turn that ends takes up the next page of the agent's messages, so more grants than one pass takes, or a work
 * item a missed delivery dropped, still reach the agent while its session runs.
 */
final readonly class ReconcileMessagesAfterTurn implements Listener
{
    public function __construct(private GrantedWorkDelivery $delivery) {}

    public function handle(SessionTurnRecorded $event): void
    {
        if ($event->status !== SessionTurnStatus::Exited) {
            return;
        }

        $session = AgentSession::findById($event->sessionId);
        $agent = Agent::query()->findOrFail($session->agent_id);
        $this->delivery->reconcile($agent);
    }
}
