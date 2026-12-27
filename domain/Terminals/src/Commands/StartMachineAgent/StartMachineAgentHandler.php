<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartMachineAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\MachineCopyStart;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\MachineAccess;
use Domain\Terminals\Support\MachineCopyStarter;
use Domain\Terminals\Support\MachineStartProject;
use Generator;

/**
 * Opens the authenticated run and keeps it waiting for the machine's copy of its project.
 */
#[Handles(StartMachineAgentCommand::class)]
final readonly class StartMachineAgentHandler extends CommandHandler
{
    public function __construct(
        private MachineAccess $access,
        private MachineStartProject $projects,
        private AgentsApi $agents,
        private LocalAgentAccountChooser $accounts,
        private MachineCopyStarter $copies,
    ) {}

    /**
     * Reserves the run only for the owner and an available driver on their machine.
     *
     * @param  StartMachineAgentCommand  $command
     * @param  Machine  $machine
     * @param  Actor  $actor
     * @return Generator<int, PublishAgentFilesCommand, mixed, StartedConversationData>
     */
    public function handle(StartMachineAgentCommand $command, Machine $machine, Actor $actor): Generator
    {
        $start = $command->start;
        $ownerId = $this->access->ownerFor($actor, $start->origin);

        $machine->checkStart($ownerId, $start->options->provider);

        $project = $this->projects->forOwner($start->origin, $ownerId, $start->project);
        $conversation = $this->openConversation($ownerId, $start->options);

        $this->prepare($machine, $project, $command, $conversation, $ownerId);

        yield new PublishAgentFilesCommand([$conversation->agentActorId]);

        return $conversation;
    }

    /**
     * Opens a conversation on a usable account or the machine's own sign-in.
     */
    private function openConversation(string $ownerId, AgentStartOptions $options): StartedConversationData
    {
        return $this->agents->startConversation(
            $this->accounts->idFor($ownerId, $options->provider),
            label: $options->role,
            driver: $options->provider->relayDriver(),
            model: $options->model,
            effort: $options->effort,
            role: Option::fromValue($options->role),
        );
    }

    /**
     * Opens the driver run and records the work before handing it to the worker.
     */
    private function prepare(
        Machine $machine,
        ProjectContract $project,
        StartMachineAgentCommand $command,
        StartedConversationData $conversation,
        string $ownerId,
    ): void {
        $start = $command->start;
        $returnToProject = $this->projects->usesAnotherProject($start->origin, $project, $start->project);

        $copy = new MachineCopyStart(
            $start->options->provider,
            $start->options->role,
            $this->projects->sourceOf($start->origin, $project, $returnToProject, $start->commit),
            $returnToProject,
            parent: new Some($start->origin),
            commit: $start->commit,
        );

        $this->copies->prepare($machine->asResource(), $project, $conversation, $copy, $ownerId);
    }
}
