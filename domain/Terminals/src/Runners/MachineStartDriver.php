<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\InboxSubject;
use Domain\Machines\Contracts\MachineContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Enums\BundleSource;
use Domain\Terminals\Dto\FromSnapshot;
use Domain\Terminals\Dto\MachineCopyStart;
use Domain\Terminals\Dto\MachineDestination;
use Domain\Terminals\Dto\MachineMove;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Exceptions\UnsupportedStart;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\MachineAccess;
use Domain\Terminals\Support\MachineChooser;
use Domain\Terminals\Support\MachineCopyStarter;
use Domain\Terminals\Support\MachineStartProject;
use Generator;
use Override;

/**
 * Starts agents on the machines a user connected, each in a copy of the project of its own: a new one, and one that moves
 * from another machine.
 */
final readonly class MachineStartDriver implements AgentStartDriver
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private MachineAccess $access,
        private MachineStartProject $projects,
        private MachineChooser $machines,
        private LocalAgentAccountChooser $accounts,
        private MachineCopyStarter $copies,
        private ChatAgentReader $chatAgents,
        private AgentsApi $agents,
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(AgentPlace $place): bool
    {
        return $place instanceof OnMachine || $place instanceof FromSnapshot;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountsOn(AgentStartRequest $request, AccountProvider $provider): array
    {
        $place = $request->place;

        if (! $place instanceof OnMachine) {
            return [];
        }

        return $this->accounts->accountsOnMachine($this->ownerFor($request, $place), $provider);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AgentStartRequest $request): PreparedAgentStart
    {
        $place = $request->place;

        if ($place instanceof OnMachine && $request->data instanceof NewAgentData) {
            return $this->prepareNew($request, $place, $request->data);
        }

        if ($place instanceof FromSnapshot && $request->data instanceof ResumeAgentData) {
            return $this->prepareMove($request, $place, $request->data);
        }

        throw UnsupportedStart::atMachine();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        $runId = $this->preparedRunId($subject, $plan);
        $inboxId = $this->runs->findOrFailById($runId)->subject;

        // Its files are copied and the machine takes it when it is there and has room: a wait, no start yet.
        foreach (InboxSubject::inboxIdOf($inboxId) as $conversationId) {
            $this->agents->recordStartStep($subject->agent->actorId, $conversationId, StartStep::CopyProject);
        }

        yield new PublishAgentFilesCommand([$subject->agent->actorId]);

        return $subject->withRun($runId);
    }

    /**
     * The program without a window on a machine of the user the work is for, on an account that works there.
     */
    private function prepareNew(AgentStartRequest $request, OnMachine $place, NewAgentData $data): PreparedAgentStart
    {
        $provider = $this->providers->of($data->provider);
        $ownerId = $this->ownerFor($request, $place);

        $project = $place->origin
            ->map($this->projects->forOwner(?, $ownerId, $place->project))
            ->getOrCall(fn (): ProjectContract => $this->projects->selectedFor($place->project->get(), $ownerId));

        $machine = $this->machineFor($place, $ownerId, $provider);

        $copy = $this->copyFor($place, $project, $provider, $data->role->getOrElse($data->label));
        $destination = new MachineDestination($machine, $project, $copy, $ownerId);
        $placement = Option::when($place->isAny(), static fn (): string => self::choiceOf($machine));

        return new PreparedAgentStart(
            $provider->relayDriver(),
            $this->accounts->idOnMachine($ownerId, $provider, $data->accountId),
            new Some($destination),
            $placement,
        );
    }

    /**
     * The user the work is for: the one whose private chat the run works in, or the user who asks for a chat, who may come
     * from a chat that is private as well.
     */
    private function ownerFor(AgentStartRequest $request, OnMachine $place): string
    {
        foreach ($place->origin as $origin) {
            return $this->access->ownerFor($request->actor, $origin);
        }

        $ownerId = $request->actor->actorId();

        foreach ($place->sourceInbox as $inboxId) {
            $this->access->requirePrivateInbox($request->actor, $ownerId, $inboxId);
        }

        return $ownerId;
    }

    /**
     * Where the files of the copy come from and where its work goes back to: the project for a chat, and for the work of a
     * run what that run has.
     */
    private function copyFor(
        OnMachine $place,
        ProjectContract $project,
        AccountProvider $provider,
        string $role,
    ): MachineCopyStart {
        foreach ($place->origin as $origin) {
            $returnToProject = $this->projects->usesAnotherProject($origin, $project, $place->project);
            $source = $this->projects->sourceOf($origin, $project, $returnToProject, $place->commit);

            return new MachineCopyStart(
                $provider,
                $role,
                $source,
                $returnToProject,
                new Some($origin),
                $place->commit,
            );
        }

        return new MachineCopyStart($provider, $role, BundleSource::Project, returnToProject: true);
    }

    /**
     * The program and the account the agent has, on the machine it moves to; refused when its chat went on since the move
     * was ready.
     */
    private function prepareMove(
        AgentStartRequest $request,
        FromSnapshot $place,
        ResumeAgentData $data,
    ): PreparedAgentStart {
        $agent = $request->existing->get();

        $chat = TerminalChat::query()
            ->forRun($place->sourceRunId)
            ->forOwner($request->actor->actorId())
            ->forAgent($agent->actorId)
            ->inInbox($data->inboxId)
            ->option()
            ->filter(static fn (TerminalChat $found): bool => $found->version === $place->version)
            ->getOrThrow(TerminalChatRefused::changed());

        if (! MachineAgent::query()->whereKey($place->reservationId)->forRun($place->sourceRunId)->exists()) {
            throw TerminalChatRefused::changed();
        }

        $provider = $this->chatAgents->providerOf($chat->asResource());
        $machine = $this->machines->withId($chat->owner_id, $place->destinationId);

        $this->accounts->idOnMachine($chat->owner_id, $provider, new Some($agent->accountId));

        return new PreparedAgentStart(
            $agent->driver,
            $agent->accountId,
            new Some(new MachineMove($machine, $provider, $place)),
        );
    }

    /**
     * The chosen machine and the facts that made it the one with the most room.
     */
    private static function choiceOf(MachineContract $machine): string
    {
        return __('terminals.machines.chosen', [
            'machine' => $machine->name->get(),
            'places' => $machine->room()->freePlaces(),
            'memory' => $machine->room()->freeMemory(),
            'waiting' => $machine->room()->waitingProcesses,
        ]);
    }

    /**
     * The run on the machine, new or moved.
     */
    private function preparedRunId(StartedAgent $subject, PreparedAgentStart $plan): string
    {
        if ($subject->opened->isDefined()) {
            return $this->copies->prepare($plan->detailsFor(MachineDestination::class), $subject->conversation());
        }

        return $this->copies->move($plan->detailsFor(MachineMove::class));
    }

    /**
     * The machine the agent starts on.
     */
    private function machineFor(OnMachine $place, string $ownerId, AccountProvider $provider): MachineContract
    {
        if ($place->isAny()) {
            return $this->machines->withMostRoom($ownerId, $provider);
        }

        return $this->machines->named($ownerId, $place->name);
    }
}
