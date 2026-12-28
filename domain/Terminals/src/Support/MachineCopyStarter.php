<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleSource;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Dto\MachineAgentWork;
use Domain\Terminals\Dto\MachineCopyStart;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\MachineResource;
use Illuminate\Support\Str;

/**
 * Reserves the authenticated run and bundles for a new copy on a machine.
 */
final readonly class MachineCopyStarter
{
    public function __construct(
        private ProjectsApi $bundles,
        private ActorResolver $actors,
        private LocalAgentLauncher $launcher,
    ) {}

    /**
     * Gives the worker a run only after the project files have been verified.
     */
    public function prepare(
        MachineResource $machine,
        ProjectContract $project,
        StartedConversationData $conversation,
        MachineCopyStart $copy,
        string $ownerId,
    ): void {
        $provider = $copy->provider;
        $host = new Some($machine->id);
        $run = $this->launcher->openRun($conversation->agentActorId, $conversation->inbox->id, $project, $provider, true, $host);
        $branch = LocalAgentLauncher::branchFor($copy->role, $conversation->agentActorId);
        $code = strtolower((string) Str::ulid());
        $parentId = $copy->parent->map(static fn (RunOrigin $parent): string => $parent->actorId);

        $data = CreateTerminalChatData::new(
            $code,
            skipsPermissions: true,
            canType: false,
            parentActorId: $parentId->getOrElse(null),
            copyBranch: $branch,
            isInCopy: true,
            hasTerminalWindow: false,
        );

        $owner = $this->actors->actorOf($ownerId);
        $agent = $this->actors->actorOf($conversation->agentActorId);
        $chat = TerminalChat::create($owner, $project, $agent, $conversation->inbox, $run->run, $data);
        $start = $this->launcher->startData($chat->asResource(), $run, $provider);
        $sourceRunId = $copy->parent->map(static fn (RunOrigin $parent): string => $parent->runId)->getOrElse($run->run->id);
        $readerRunId = $copy->returnToProject ? $run->run->id : $sourceRunId;
        $returnSource = $copy->returnToProject ? BundleSource::ProjectReturn : BundleSource::Machine;

        $outbound = $this->bundles->openBundle($project->id, $sourceRunId, $run->run->id, $branch, $copy->source, $copy->commit);
        $return = $this->bundles->openBundle($project->id, $run->run->id, $readerRunId, $branch, $returnSource);
        $work = new MachineAgentWork($run->run->id, $readerRunId, $start, $outbound->id, $return->id, $copy->commit);

        MachineAgent::create($machine, $chat, $work);
    }
}
