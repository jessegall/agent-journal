<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AdvanceMachineMove;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\ProjectBundleFilters;
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Dto\FromSnapshot;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachineStartCheck;
use Generator;

/**
 * Stops the old run before handing the same chat and agent to the destination.
 */
#[Handles(AdvanceMachineMoveCommand::class)]
final readonly class AdvanceMachineMoveHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private CurrentActor $current,
        private MachinesApi $machines,
        private MachineStartCheck $check,
        private DriverRunStore $runs,
        private ProjectsApi $projects,
    ) {}

    /**
     * Keeps a pending move waiting until its snapshot and source stop are confirmed.
     *
     * @param  AdvanceMachineMoveCommand  $command
     * @param  MachineAgent  $machineAgent
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, EndDriverRunCommand, mixed, void>
     */
    public function handle(
        AdvanceMachineMoveCommand $command,
        MachineAgent $machineAgent,
        TerminalChat $terminalChat,
    ): Generator {
        $move = $machineAgent->move->getOrElse(new None());

        if (! $move instanceof MachineMoveData || $move->destinationId !== $command->destinationId) {
            return;
        }

        if ($terminalChat->driver_run_id !== $machineAgent->run_id) {
            $machineAgent->finishMove();

            return;
        }

        $destinationFilters = MachineFilters::all()->only($command->destinationId)->withRoom();
        $found = $this->machines->findFirst($destinationFilters);
        $destination = $found->getOrThrow(MachineStartRefused::unknown());

        $this->check->check($destination, $terminalChat->owner_id);

        $machineAgent->acceptMove();

        $sourceFilters = MachineFilters::all()->only($machineAgent->machine_id)->online();
        $online = $this->machines->exists($sourceFilters);

        if ($move->snapshot->isEmpty()) {
            $snapshot = $this->chooseSnapshot($machineAgent, $move, $online);

            foreach ($snapshot as $commit) {
                $machineAgent->stopForMove($machineAgent->move->get()->withSnapshot($commit));
            }
        }

        $snapshot = $machineAgent->move->get()->snapshot;

        if ($snapshot->isEmpty() || ($online && $machineAgent->ended_at->isEmpty())) {
            return;
        }

        if ($machineAgent->ended_at->isEmpty() && ! $move->useSavedSnapshot) {
            return;
        }

        yield new EndDriverRunCommand($machineAgent->run_id);

        $machineAgent->markEnded();

        $this->startAt($destination, $machineAgent, $terminalChat, $snapshot->get());

        $machineAgent->finishMove();
    }

    /**
     * The newest complete snapshot that the user allows this move to use.
     *
     * @param  MachineAgent  $source
     * @param  MachineMoveData  $move
     * @param  bool  $online
     * @return Option<string>
     */
    private function chooseSnapshot(MachineAgent $source, MachineMoveData $move, bool $online): Option
    {
        if (! $online && ! $move->useSavedSnapshot) {
            return new None();
        }

        $run = DriverRunFilters::all()->only($source->run_id)->withActivity();
        $working = $this->runs->findMany($run)->first();

        if ($online && $working instanceof DriverRunContract && $working->isWorkingOnTurn()) {
            return new None();
        }

        $filters = ProjectBundleFilters::forProject($source->project_id)->readySnapshotsOf($source->run_id);

        if ($online) {
            $filters = $filters->openedSince($move->requestedAt);
        }

        return Option::fromValue($this->projects->findBundles($filters)->first())
            ->filter($this->snapshotIsComplete(...))
            ->flatMap(static fn (ProjectBundleContract $bundle): Option => $bundle->commit);
    }

    /**
     * Whether the snapshot's separately verified private files are also ready.
     */
    private function snapshotIsComplete(ProjectBundleContract $bundle): bool
    {
        foreach ($bundle->extrasBundleId as $id) {
            $filters = ProjectBundleFilters::forProject($bundle->projectId)->only($id);
            $extras = $this->projects->findBundles($filters)->first();

            return $extras instanceof ProjectBundleContract && $extras->status->is(BundleStatus::Ready);
        }

        return true;
    }

    /**
     * Has the agent of the chat go on at the destination, from the snapshot.
     */
    private function startAt(MachineContract $destination, MachineAgent $source, TerminalChat $chat, string $snapshot): void
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $place = new FromSnapshot($source->id, $source->run_id, $destination->id, $snapshot, $chat->version);
        $start = fn (): StartedAgent => $this->agents->resume($place, $agent->id, $chat->inbox_id);

        $this->current->actingAs($chat->owner_id, $start);
    }
}
