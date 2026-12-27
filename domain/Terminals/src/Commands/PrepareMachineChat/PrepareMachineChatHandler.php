<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\PrepareMachineChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use Domain\Projects\Enums\BundleSource;
use Domain\Terminals\Dto\MachineCopyStart;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineAccess;
use Domain\Terminals\Support\MachineCopyStarter;
use Domain\Terminals\Support\MachineStartProject;
use Generator;

/**
 * Gives a new conversation a separate copy of the owner's project.
 */
#[Handles(PrepareMachineChatCommand::class)]
final readonly class PrepareMachineChatHandler extends CommandHandler
{
    public function __construct(
        private MachineStartProject $projects,
        private MachineAccess $access,
        private MachineCopyStarter $copies,
    ) {}

    /**
     * Reserves the machine while the new conversation is being created.
     *
     * @param  PrepareMachineChatCommand  $command
     * @param  Machine  $machine
     * @param  Actor  $actor
     * @return Generator<int, PublishAgentFilesCommand, mixed, void>
     */
    public function handle(PrepareMachineChatCommand $command, Machine $machine, Actor $actor): Generator
    {
        $start = $command->start;
        $ownerId = $actor->actorId();

        $machine->checkStart($ownerId, $start->provider);

        foreach ($start->sourceInbox as $inboxId) {
            $this->access->requirePrivateInbox($actor, $ownerId, $inboxId);
        }

        $project = $this->projects->selectedFor($start->project, $ownerId);
        $copy = new MachineCopyStart($start->provider, $start->label, BundleSource::Project, returnToProject: true);

        $this->copies->prepare($machine->asResource(), $project, $start->conversation, $copy, $ownerId);

        yield new PublishAgentFilesCommand([$start->conversation->agentActorId]);
    }
}
