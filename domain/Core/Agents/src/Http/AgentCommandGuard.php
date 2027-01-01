<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Authorization\CommandRecords;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\ConcernsActor;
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
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Policies\AgentPolicy;
use Domain\Core\Agents\Support\AgentStopAccess;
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

    /**
     * The records that belong to one actor, whose commands are about that actor.
     */
    private const array ACTOR_RECORDS = [Process::class, ScratchVolume::class];

    public function __construct(
        private AgentPolicy $policy,
        private AgentStopAccess $access,
        private DriverRunStore $runs,
        private UserPermissions $permissions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        if ($command === DismissAgentCommand::class) {
            return false;
        }

        return in_array($command, self::OF_ACTORS, true) || CommandRecords::isNamedBy($command, Agent::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if ($this->permissions->coversAll($user)) {
            return true;
        }

        if ($command instanceof StopDriverRunCommand) {
            return $this->access->allowsRun($user, $this->runs->findOrFailById($command->runId));
        }

        foreach (self::actorIdIn($command) as $actorId) {
            return $this->access->allowsActor($user, $actorId);
        }

        $agentIds = CommandRecords::idsIn($command)[Agent::class] ?? [];
        $agents = Agent::query()->findMany($agentIds);

        return $agents->count() === count($agentIds) && $agents->every($this->policy->dismiss($user, ?));
    }

    /**
     * The id of the actor the command is about; none for a command that names an agent by its own id or none at all.
     *
     * @param  Command  $command
     * @return Option<string>
     */
    private static function actorIdIn(Command $command): Option
    {
        if ($command instanceof ConcernsActor) {
            return new Some($command->concernedActorId());
        }

        $ids = CommandRecords::idsIn($command);

        foreach (self::ACTOR_RECORDS as $record) {
            foreach ($ids[$record] ?? [] as $recordId) {
                return new Some($record::query()->findOrFail($recordId)->actor_id);
            }
        }

        return new None();
    }
}
