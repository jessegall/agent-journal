<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Agents\Models\Agent;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\GrantedWorkDelivery;
use App\Sessions\Events\SessionOpened;

/**
 * A session that opens finds its agent's messages again: each inbox with unread messages since the agent joined gets
 * its reading state, and each message it read, was granted and never answered gets its answering state once, the
 * grant marked delivered. A read without a grant starts no work.
 */
#[InCommandTransaction]
final readonly class ReconcileMessageStates implements Listener
{
    public function __construct(private GrantedWorkDelivery $delivery) {}

    public function handle(SessionOpened $event): void
    {
        $agent = Agent::query()->findOrFail($event->agentId);
        $this->delivery->reconcileLocked($agent);
    }
}
