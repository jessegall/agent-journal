<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\AgentProjectCompletion;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentSessionEnded;

final readonly class ApplyProjectChangeOnSessionEnd implements Listener
{
    public function __construct(private AgentProjectCompletion $changes) {}

    public function handle(AgentSessionEnded $event): void
    {
        $this->changes->afterSession($event->sessionId);
    }
}
