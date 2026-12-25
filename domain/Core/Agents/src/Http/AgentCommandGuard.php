<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Authorization\CommandRecords;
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
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Policies\AgentPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets a user stop, change or delete an agent, or what is its own, when it works for them or they take part in the chat
 * it has with a user. An agent that works for nobody is left to the owners of the journal.
 */
final readonly class AgentCommandGuard implements PageCommandGuard
{
    /**
     * The commands that name no agent, but its actor or something of it.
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
        private AgentUserChat $userChat,
        private AgentPolicy $policy,
        private JournalOwners $owners,
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        return in_array($command, self::OF_ACTORS, true) || CommandRecords::isNamedBy($command, Agent::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if ($command instanceof StopDriverRunCommand) {
            $run = $this->runs->findOrFailById($command->runId);

            return InboxSubject::inboxIdOf($run->subject)
                ->map($this->mayChange(?, $user))
                ->getOrCall(fn (): bool => $this->mayChangeActor($run->actorId, $user));
        }

        foreach (self::actorIdIn($command) as $actorId) {
            return $this->mayChangeActor($actorId, $user);
        }

        $agentIds = CommandRecords::idsIn($command)[Agent::class] ?? [];
        $agents = Agent::query()->findMany($agentIds);

        return $agents->count() === count($agentIds) && $agents->every($this->mayChangeAgent(?, $user));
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

        $agents = Agent::query()->forActorIds([$actorId])->get();

        if ($agents->isEmpty()) {
            return $this->owners->includes($user);
        }

        return $agents->every($this->mayChangeAgent(?, $user));
    }

    /**
     * Whether the agent works for the user, or for someone and has a chat the user takes part in.
     */
    private function mayChangeAgent(Agent $agent, Actor $user): bool
    {
        if ($this->policy->update($user, $agent)) {
            return true;
        }

        return $agent->owner_actor_id->isDefined()
            && $this->userChat->of($agent)->map($this->mayChange(?, $user))->getOrElse(false);
    }

    /**
     * Whether the user takes part in the chat, or may change every agent of a conversation of agents alone.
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
        $agents = Agent::query()->forActorIds($memberIds)->get();

        return $agents->count() === count($memberIds) && $agents->every($this->policy->update($user, ?));
    }
}
