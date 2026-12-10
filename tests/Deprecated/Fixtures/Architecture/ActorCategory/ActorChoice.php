<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\ActorCategory;

use App\Deprecated\Actors\ActorReference;

final readonly class ActorChoice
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

    public function canRead(ActorReference $actor, string $delegate): bool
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
