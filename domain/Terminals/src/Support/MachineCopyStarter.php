<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Machines\Contracts\MachineContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleSource;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Dto\MachineAgentWork;
use Domain\Terminals\Dto\MachineDestination;
use Domain\Terminals\Dto\MachineMove;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Str;

/**
 * Reserves the authenticated run and bundles for a new copy on a machine.
 */
final readonly class MachineCopyStarter
{
    public function __construct(
        private ProjectsApi $projects,
        private ActorResolver $actors,
        private LocalAgentLauncher $launcher,
        private DriverRunStore $runs,
    ) {}

    /**
     * Reserves a run of a new agent on the machine chosen for it, which gets it once its files are verified, and gives the
     * id of that run.
     */
    public function prepare(MachineDestination $destination, StartedConversationData $conversation): string
    {
        $copy = $destination->copy;
        $project = $destination->project;

        $opened = $this->launcher->openRun(
            $conversation->agentActorId,
            $conversation->inbox->id,
            $project,
            $copy->provider,
            isInCopy: true,
            executionHost: new Some($destination->machine->id),
        );

        $runId = $opened->run->id;
        $chat = $this->createChat($destination, $conversation, $opened->run);
        $branch = $chat->copy_branch->get();
        $sourceRunId = $copy->parent->map(static fn (RunOrigin $parent): string => $parent->runId)->getOrElse($runId);
        $readerRunId = $copy->returnToProject ? $runId : $sourceRunId;
        $returnSource = $copy->returnToProject ? BundleSource::ProjectReturn : BundleSource::Machine;

        $outbound = $this->projects->openBundle(
            $project->id,
            $sourceRunId,
            $runId,
            $branch,
            $copy->source,
            $copy->commit,
        );

        $return = $this->projects->openBundle($project->id, $runId, $readerRunId, $branch, $returnSource);
        $start = $this->launcher->startData($chat->asResource(), $opened, $copy->provider);
        $work = new MachineAgentWork($runId, $readerRunId, $start, $outbound->id, $return->id, $copy->commit);

        return self::reserve($destination->machine, $chat, $work);
    }

    /**
     * Reserves the next run of an agent on the machine it moves to, from the snapshot of its work, and gives the id of
     * that run. Its work goes back to the run it worked for while that is open, or else to the project.
     */
    public function move(MachineMove $move): string
    {
        $source = MachineAgent::query()->findOrFail($move->place->reservationId);
        $chat = TerminalChat::query()->forRun($move->place->sourceRunId)->firstOrFail();
        $project = $this->projects->findOrFailById($source->project_id);
        $branch = $chat->copy_branch->getOrThrow(MachineStartRefused::cannotMove());

        $opened = $this->launcher->openRun(
            $chat->agent_actor_id,
            $chat->inbox_id,
            $project,
            $move->provider,
            isInCopy: true,
            executionHost: new Some($move->machine->id),
        );

        if ($chat->is_connected) {
            $chat->disconnect();
        }

        $chat->startAgain($opened->run);

        $runId = $opened->run->id;
        $commit = new Some($move->place->commit);

        $sourceRunId = $this->runs->findById($source->source_run_id)
            ->filter(static fn (DriverRunContract $run): bool => $run->isActive())
            ->map(static fn (DriverRunContract $run): string => $run->id)
            ->getOrElse($runId);

        $returnSource = $sourceRunId === $runId ? BundleSource::ProjectReturn : BundleSource::Machine;

        $outbound = $this->projects->openBundle(
            $project->id,
            $runId,
            $runId,
            $branch,
            BundleSource::SnapshotDepot,
            $commit,
        );

        $return = $this->projects->openBundle($project->id, $runId, $sourceRunId, $branch, $returnSource);
        $start = $this->launcher->startData($chat->asResource(), $opened, $move->provider);
        $work = new MachineAgentWork($runId, $sourceRunId, $start, $outbound->id, $return->id, $commit);

        return self::reserve($move->machine, $chat, $work);
    }

    /**
     * The terminal chat of the new agent, on a branch of its own, for the user the work is for.
     */
    private function createChat(
        MachineDestination $destination,
        StartedConversationData $conversation,
        DriverRunContract $run,
    ): TerminalChat {
        $copy = $destination->copy;
        $parentId = $copy->parent->map(static fn (RunOrigin $parent): string => $parent->actorId);
        $startCode = strtolower((string) Str::ulid());

        $data = CreateTerminalChatData::new(
            $startCode,
            skipsPermissions: true,
            canType: false,
            parentActorId: $parentId->getOrElse(null),
            copyBranch: LocalAgentLauncher::branchFor($copy->role, $conversation->agentActorId),
            isInCopy: true,
            hasTerminalWindow: false,
            endsWithReport: $copy->parent->isDefined(),
        );

        return TerminalChat::create(
            $this->actors->actorOf($destination->ownerId),
            $destination->project,
            $this->actors->actorOf($conversation->agentActorId),
            $conversation->inbox,
            $run,
            $data,
        );
    }

    /**
     * Holds a place on the machine for the work, and gives the id of its run.
     */
    private static function reserve(MachineContract $machine, TerminalChat $chat, MachineAgentWork $work): string
    {
        return MachineAgent::create($machine, $chat, $work)->run_id;
    }
}
