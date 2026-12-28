<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AdvanceMachineMove;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\ProjectBundleFilters;
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Dto\MachineAgentWork;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentLauncher;
use Generator;

/**
 * Stops the old run before handing the same chat and agent to the destination.
 */
#[Handles(AdvanceMachineMoveCommand::class)]
final readonly class AdvanceMachineMoveHandler extends CommandHandler
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private DriverRunStore $runs,
        private ProjectsApi $projects,
        private LocalAgentLauncher $launcher,
    ) {}

    /**
     * Keeps a pending move waiting until its snapshot and source stop are confirmed.
     *
     * @param  MachineAgent  $machineAgent
     * @param  Machine  $destination
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, EndDriverRunCommand|PublishAgentFilesCommand, mixed, void>
     */
    public function handle(MachineAgent $machineAgent, Machine $destination, TerminalChat $terminalChat): Generator
    {
        $move = $machineAgent->move->getOrElse(new None());

        if (! $move instanceof MachineMoveData || $move->destinationId !== $destination->id) {
            return;
        }

        if ($terminalChat->driver_run_id !== $machineAgent->run_id) {
            $machineAgent->finishMove();

            return;
        }

        $provider = $this->providers->of($machineAgent->startData()->driver);

        $destination->checkStart($terminalChat->owner_id);

        $machineAgent->acceptMove();

        $source = Machine::findById($machineAgent->machine_id);
        $online = $source->filter(static fn (Machine $machine): bool => $machine->isOnline())->isDefined();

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

        $this->openDestination($machineAgent, $destination, $terminalChat, $provider, $snapshot->get());

        yield new PublishAgentFilesCommand([$terminalChat->agent_actor_id]);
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
     * Opens the copy on the destination with fresh run credentials.
     */
    private function openDestination(
        MachineAgent $source,
        Machine $destination,
        TerminalChat $chat,
        AccountProvider $provider,
        string $snapshot,
    ): void {
        $project = $this->projects->findOrFailById($source->project_id);
        $origin = $chat->copy_branch->getOrThrow(MachineRefused::cannotMove());
        $run = $this->launcher->openRun($chat->agent_actor_id, $chat->inbox_id, $project, $provider, true, new Some($destination->id));

        if ($chat->is_connected) {
            $chat->disconnect();
        }

        $chat->startAgain($run->run);

        $start = $this->launcher->startData($chat->asResource(), $run, $provider);
        $commit = new Some($snapshot);
        $bundle = $this->projects->openBundle($project->id, $run->run->id, $run->run->id, $origin, BundleSource::SnapshotDepot, $commit);

        $sourceRunId = $this->runs->findById($source->source_run_id)->filter(static fn (DriverRunContract $old): bool => $old->isActive())
            ->map(static fn (DriverRunContract $old): string => $old->id)->getOrElse($run->run->id);

        $returnSource = $sourceRunId === $run->run->id ? BundleSource::ProjectReturn : BundleSource::Machine;
        $return = $this->projects->openBundle($project->id, $run->run->id, $sourceRunId, $origin, $returnSource);
        $work = new MachineAgentWork($run->run->id, $sourceRunId, $start, $bundle->id, $return->id, $commit);

        MachineAgent::create($destination->asResource(), $chat, $work);

        $source->finishMove();
    }
}
