<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\ActorCategory;

use App\Actors\ActorReference;

final readonly class ActorChoices
{
    public function greeting(ActorReference $actor): string
    {
        if ($actor->isAgent()) {
            return 'Hello, agent.';
        }

        if ($actor->isUser()) {
            return 'Hello, user.';
        }

        return $actor->isJournal() ? 'Hello, journal.' : 'Hello.';
    }

    public function mayRead(ActorReference $actor, string $delegate): bool
    {
        if ($actor->isAgentOf($delegate)) {
            return true;
        }

        return false;
    }

    public function deliver(ActorReference $recipient, string $agentId, callable $send): void
    {
        if ($recipient->isAgentOf($agentId)) {
            $send();
        }
    }
}
