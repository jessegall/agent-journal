<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Sessions\Commands\StartFreshSession\StartFreshSessionCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;
use App\Http\Contracts\PageCommandGuard;
use Domain\Chat\Support\AgentUserChat;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets a user stop the agent of a chat, or change or delete it or what is its own, only when they take part in a chat
 * with it. An agent that is in no chat of a user is left to who it works for.
 */
final readonly class ChatAgentCommandGuard implements PageCommandGuard
{
    /**
     * The commands that name no agent by its id, but an actor or something of one.
     */
    private const array OF_ACTORS = [
        DeleteScratchVolumeCommand::class,
        MarkActorOfflineCommand::class,
        StartFreshSessionCommand::class,
        StopDriverRunCommand::class,
        StopProcessCommand::class,
    ];

    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private AgentUserChat $userChat,
        private JournalOwners $owners,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        return in_array($command, self::OF_ACTORS, true) || property_exists($command, 'agentId');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if ($command instanceof StopDriverRunCommand) {
            $run = DriverRun::query()->findOrFail($command->runId);

            return InboxSubject::inboxIdOf($run->subject)
                ->map($this->mayChange(?, $user))
                ->getOrCall(fn (): bool => $this->mayChangeActor($run->actor_id, $user));
        }

        foreach (self::actorIdIn($command) as $actorId) {
            return $this->mayChangeActor($actorId, $user);
        }

        $agentId = get_object_vars($command)['agentId'] ?? null;

        if (! is_string($agentId)) {
            return true;
        }

        $agents = $this->agents->findMany(AgentFilters::all()->only($agentId));

        return $agents->isNotEmpty() && $agents->every($this->mayChangeAgent(?, $user));
    }

    /**
     * The id of the actor the command is about; none for a command that names an agent by its own id or none at all.
     *
     * @param  Command  $command
     * @return Option<string>
     */
    private static function actorIdIn(Command $command): Option
    {
        return match (true) {
            $command instanceof MarkActorOfflineCommand => new Some($command->actorId),
            $command instanceof StartFreshSessionCommand => new Some($command->agentId),
            $command instanceof StopProcessCommand => new Some(
                Process::query()->findOrFail($command->processId)->actor_id,
            ),
            $command instanceof DeleteScratchVolumeCommand => new Some(
                ScratchVolume::query()->findOrFail($command->scratchVolumeId)->actor_id,
            ),
            default => None::create(),
        };
    }

    /**
     * Whether the user is the actor or may change the agent it is; what an agent that is gone left is for the owners.
     */
    private function mayChangeActor(string $actorId, Actor $user): bool
    {
        if ($actorId === $user->actorId()) {
            return true;
        }

        $agents = $this->agents->findMany(AgentFilters::forActors($actorId));

        if ($agents->isEmpty()) {
            return $this->owners->includes($user);
        }

        return $agents->every($this->mayChangeAgent(?, $user));
    }

    /**
     * Whether the user may change the agent in the chat it uses with a user, or without one when it works for the user.
     */
    private function mayChangeAgent(AgentContract $agent, Actor $user): bool
    {
        return $this->userChat->of($agent)
            ->map($this->mayChange(?, $user))
            ->getOrCall(static fn (): bool => self::isOwnedBy($agent, $user));
    }

    /**
     * Whether the agent works for the user; an agent made before agents had owners works for anyone.
     */
    private static function isOwnedBy(AgentContract $agent, Actor $user): bool
    {
        return $agent->ownerActorId
            ->map(static fn (string $owner): bool => $owner === $user->actorId())
            ->getOrElse(true);
    }

    /**
     * Whether the user takes part in the chat; anyone does for a conversation of agents alone.
     */
    private function mayChange(string $inboxId, Actor $user): bool
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $chat = $this->inboxes->findMany($filters)->get($inboxId);

        if ($chat === null) {
            return false;
        }

        if ($chat->memberAccessOf($user->actorId())->select(InboxAccess::Full)->isDefined()) {
            return true;
        }

        $memberIds = $chat->memberActorIds();
        $agentsFilters = AgentFilters::forActors($memberIds);

        return $this->agents->findMany($agentsFilters)->count() === count($memberIds);
    }
}
