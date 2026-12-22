<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Contracts\PageCommandGuard;
use Domain\Chat\Support\AgentUserChat;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets a user stop the agent of a chat, or change or delete it, only when they take part in a chat with it. An agent that
 * is in no chat of a user is left to everyone, as before.
 */
final readonly class ChatAgentCommandGuard implements PageCommandGuard
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private AgentUserChat $userChat,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if ($command instanceof StopDriverRunCommand) {
            $subject = DriverRun::query()->findOrFail($command->runId)->subject;

            return InboxSubject::inboxIdOf($subject)
                ->map($this->mayChange(?, $user))
                ->getOrElse(true);
        }

        $agentId = get_object_vars($command)['agentId'] ?? null;

        if (! is_string($agentId)) {
            return true;
        }

        $agents = $this->agents->findMany(AgentFilters::all()->only($agentId));

        if ($command instanceof UpdateAgentCommand && ! $agents->every($this->isOwnedBy(?, $user))) {
            return false;
        }

        return $agents->every(fn (AgentContract $agent): bool => $this->userChat->of($agent)
            ->map(fn (string $chatId): bool => $this->mayChange($chatId, $user))
            ->getOrElse(true));
    }

    /**
     * Whether the agent works for the user; an agent made before agents had owners works for anyone.
     */
    private function isOwnedBy(AgentContract $agent, Actor $user): bool
    {
        return $agent->ownerActorId->map(static fn (string $owner): bool => $owner === $user->actorId())->getOrElse(true);
    }

    /**
     * Whether the user takes part in the chat; anyone does for a conversation of agents alone.
     */
    private function mayChange(string $inboxId, Actor $user): bool
    {
        return $this->inboxes->findMany(InboxFilters::writableBy($user)->only($inboxId))->isNotEmpty()
            || $this->isOfAgentsAlone($inboxId);
    }

    /**
     * Whether no user is in the chat.
     */
    private function isOfAgentsAlone(string $inboxId): bool
    {
        $memberIds = $this->inboxes->memberActorIds($inboxId);

        return $this->agents->findMany(AgentFilters::forActors($memberIds))->count() === count($memberIds);
    }
}
