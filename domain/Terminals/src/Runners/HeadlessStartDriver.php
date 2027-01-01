<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\HostStartDriver;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\BesideRun;
use Domain\Core\Agents\Dto\InLinkedFolder;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Dto\FolderStart;
use Domain\Terminals\Dto\HeadlessStart;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Exceptions\UnsupportedStart;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\FolderPermissionReader;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\LocalAgentLauncher;
use Domain\Terminals\Support\RefusedTools;
use Domain\Terminals\Support\WantedStarts;
use Generator;
use Illuminate\Support\Str;
use Override;

/**
 * Starts agents without a window on the user's machine: a new one beside the agent of a terminal there or in a linked
 * folder, and one whose program ended.
 */
final readonly class HeadlessStartDriver implements HostStartDriver
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private LocalAgentAccountChooser $accounts,
        private ActorResolver $actors,
        private LocalAgentLauncher $launcher,
        private ProjectsApi $projects,
        private DriverRunStore $runs,
        private ChatAgentReader $chatAgents,
        private RefusedTools $refused,
        private AgentsApi $agents,
        private WantedStarts $wanted,
        private FolderPermissionReader $permissions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(AgentPlace $place): bool
    {
        return $place instanceof BesideRun || $place instanceof AtPreviousHost || $place instanceof InLinkedFolder;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offersHost(RunOrigin $origin): bool
    {
        return TerminalChat::query()->forAgent($origin->actorId)->connected()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountsOn(AgentStartRequest $request, AccountProvider $provider): array
    {
        $place = $request->place;

        if (! $place instanceof BesideRun) {
            return [];
        }

        $hosts = TerminalChat::query()->forAgent($place->origin->actorId)->connected()->option();

        foreach ($hosts as $host) {
            if ($host->worksOnMachine()) {
                return $this->accounts->accountsOnMachine($host->owner_id, $provider);
            }

            return $this->accounts->accountsBeside($host->owner_id, $provider);
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AgentStartRequest $request): PreparedAgentStart
    {
        $place = $request->place;

        if ($place instanceof BesideRun && $request->data instanceof NewAgentData) {
            return $this->prepareNew($place, $request->data);
        }

        if ($place instanceof InLinkedFolder && $request->data instanceof NewAgentData) {
            return $this->prepareInFolder($request, $place, $request->data);
        }

        if ($place instanceof AtPreviousHost && $request->data instanceof ResumeAgentData) {
            return self::prepareAgain($request, $place);
        }

        throw UnsupportedStart::besideTerminal();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        $runId = $this->runId($subject, $plan);
        $chat = TerminalChat::query()->forRun($runId)->firstOrFail();

        if ($chat->awaits_first_start) {
            $this->agents->awaitMachineStart($subject->agent->actorId, $chat->inbox_id, $chat->machine_name);
        } else {
            $this->agents->recordStartStep($subject->agent->actorId, $chat->inbox_id, StartStep::StartDriver);
        }

        yield new PublishAgentFilesCommand([$subject->agent->actorId]);

        return $subject->withRun($runId);
    }

    /**
     * The program without a window beside the terminal, on an account that works on the machine of its user; refused
     * when the run left that terminal.
     */
    private function prepareNew(BesideRun $place, NewAgentData $data): PreparedAgentStart
    {
        $host = TerminalChat::query()
            ->forAgent($place->origin->actorId)
            ->connected()
            ->option()
            ->getOrThrow(TerminalChatRefused::notConnected());

        $provider = $this->providers->of($data->provider);

        $accountId = self::chosenFor($data, $provider)
            ->getOrCall(fn (): string => $this->accountIdBeside($host, $provider));

        $details = new HeadlessStart(
            $host->asResource(),
            $this->projects->findOrFailById($host->project_id),
            $provider,
            $data->role->getOrElse($data->label),
            $place->isInCopy,
            $this->runs->findOrFailById($host->driver_run_id)->executionHost,
            $place->commit,
        );

        return new PreparedAgentStart($provider->relayDriver(), $accountId, new Some($details));
    }

    /**
     * The program for a folder on a machine the user ran a chat of this project on; refused for any other machine.
     */
    private function prepareInFolder(
        AgentStartRequest $request,
        InLinkedFolder $place,
        NewAgentData $data,
    ): PreparedAgentStart {
        $ownerId = $request->actor->actorId();

        $known = TerminalChat::query()
            ->forOwner($ownerId)
            ->forProject($place->project)
            ->where('machine_mark', $place->machine)
            ->where('linked_folder', $place->folder)
            ->latest('id')
            ->option()
            ->getOrThrow(TerminalChatRefused::notConnected());

        $provider = $this->providers->of($data->provider);
        $accountId = self::chosenFor($data, $provider)
            ->getOrCall(fn (): string => $this->accounts->idFor($ownerId, $provider));

        $project = $this->projects->findFirst(ProjectFilters::all()->withFolderLinks()->only($place->project))
            ->filter(static fn (ProjectContract $linked): bool => $linked->isLinkedTo(
                $place->folder,
                $ownerId,
                $known->machine_name,
                $known->machine_mark,
            ))
            ->getOrThrow(TerminalChatRefused::notConnected());

        $skipping = $this->permissions->skippingOf($ownerId)->only($known->placeKey())->collapse()->all();

        $details = new FolderStart(
            $ownerId,
            $this->projects->findOrFailById($project->id),
            $provider,
            $place->machine,
            $known->machine_name,
            $place->folder,
            in_array($provider->key(), $skipping, true),
        );

        return new PreparedAgentStart($provider->relayDriver(), $accountId, new Some($details));
    }

    /**
     * The program and the account the agent has; refused when its chat went on since, or may not start here again.
     */
    private static function prepareAgain(AgentStartRequest $request, AtPreviousHost $place): PreparedAgentStart
    {
        $agent = $request->existing->get();

        TerminalChat::query()
            ->whereKey($place->chatId)
            ->forAgent($agent->actorId)
            ->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->mayResumeAt($place))
            ->getOrThrow(TerminalChatRefused::changed());

        return new PreparedAgentStart($agent->driver, $agent->accountId, new Some($place));
    }

    /**
     * Opens the run of a new agent in a terminal chat of its own, has the terminal of its host start it, and gives the
     * id of that run.
     */
    private function startNew(HeadlessStart $start, StartedAgent $subject): string
    {
        $conversation = $subject->conversation();

        $opened = $this->launcher->openRun(
            $subject->agent->actorId,
            $conversation->inbox->id,
            $start->project,
            $start->provider,
            $start->isInCopy(),
            $start->executionHost,
        );

        $chat = $this->createChat($start, $subject, $opened->run);

        $this->launcher->launch($chat, $opened, $start->provider, $start->project, startCommit: $start->commit);

        return $opened->run->id;
    }

    /**
     * Opens a run that no program has yet, in a chat that waits for one on the machine, and gives the id of that run.
     */
    private function startInFolder(FolderStart $start, StartedAgent $subject): string
    {
        $conversation = $subject->conversation();

        $opened = $this->launcher->openRun(
            $subject->agent->actorId,
            $conversation->inbox->id,
            $start->project,
            $start->provider,
            isInCopy: false,
        );

        $chat = TerminalChat::create(
            $this->actors->actorOf($start->ownerId),
            $start->project,
            $subject->agent,
            $conversation->inbox,
            $opened->run,
            CreateTerminalChatData::new(
                strtolower((string) Str::ulid()),
                skipsPermissions: $start->skipsPermissions,
                hasTerminalWindow: false,
            ),
            machineMark: new Some($start->machine),
            machineName: $start->machineName,
            linkedFolder: new Some($start->folder),
        );

        $chat->awaitFirstStart();

        $this->wanted->note($start->machine, $chat->startableFrom());

        return $opened->run->id;
    }

    /**
     * The terminal chat of the new agent, for the owner of its host and with the same answer to permission questions. A
     * writer gets a branch of its own.
     */
    private function createChat(HeadlessStart $start, StartedAgent $subject, DriverRunContract $run): TerminalChat
    {
        $branch = $this->branchOfWriter($start, $subject);
        $startCode = strtolower((string) Str::ulid());

        $data = CreateTerminalChatData::new(
            $startCode,
            skipsPermissions: $start->host->skipsPermissions,
            parentActorId: $start->host->agentActorId,
            copyBranch: $branch,
            isInCopy: $start->isInCopy(),
            hasTerminalWindow: false,
            endsWithReport: true,
        );

        return TerminalChat::create(
            $this->actors->actorOf($start->host->ownerId),
            $start->project,
            $subject->agent,
            $subject->conversation()->inbox,
            $run,
            $data,
        );
    }

    /**
     * Binds the chat to a new run, has the terminal start it in the folder it worked in before, and gives the id of that
     * run.
     */
    private function startAgain(AtPreviousHost $place): string
    {
        $chat = TerminalChat::query()->findOrFail($place->chatId);
        $provider = $this->chatAgents->providerOf($chat->asResource());
        $project = $this->projects->findOrFailById($chat->project_id);
        $executionHost = $this->runs->findOrFailById($place->lastRunId)->executionHost;

        $opened = $this->launcher->openRun(
            $chat->agent_actor_id,
            $chat->inbox_id,
            $project,
            $provider,
            $chat->is_in_copy,
            $executionHost,
            $place->tokenHash,
        );

        $sessionRunId = $chat->sessionRunId();

        $chat->startAgain($opened->run);

        // Only a program that takes the start brings a token, and its answer can get lost.
        if ($place->tokenHash->isDefined()) {
            $chat->awaitFirstSign();
        }

        if ($chat->runs_without_terminal && ! $chat->skips_permissions) {
            $this->refused->watch($opened->run->id, $chat->id, $provider->toolsRefusedWithoutTerminal());
        }

        $this->launcher->launch($chat, $opened, $provider, $project, new Some($sessionRunId));

        return $opened->run->id;
    }

    /**
     * The run the agent goes on in: a new one, or again the previous one.
     */
    private function runId(StartedAgent $subject, PreparedAgentStart $plan): string
    {
        if ($plan->details->filter(static fn (JournalDto $details): bool => $details instanceof FolderStart)->isDefined()) {
            return $this->startInFolder($plan->detailsFor(FolderStart::class), $subject);
        }

        if ($subject->opened->isDefined()) {
            return $this->startNew($plan->detailsFor(HeadlessStart::class), $subject);
        }

        return $this->startAgain($plan->detailsFor(AtPreviousHost::class));
    }

    /**
     * The branch of an agent that writes.
     */
    private function branchOfWriter(HeadlessStart $start, StartedAgent $subject): mixed
    {
        if (! $start->isWriter) {
            return null;
        }

        return LocalAgentLauncher::branchFor($start->role, $subject->agent->actorId);
    }

    /**
     * The chosen account when its sign-in works on the machine; none when nothing was chosen, and for a provider whose
     * sign-ins stay where they were made.
     *
     * @param  NewAgentData  $data
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    private static function chosenFor(NewAgentData $data, AccountProvider $provider): Option
    {
        return $data->accountId->filter(static fn (): bool => $provider->signIn()->worksOnOtherMachines());
    }

    /**
     * The account an agent beside the chat starts on.
     */
    private function accountIdBeside(TerminalChat $host, AccountProvider $provider): string
    {
        if ($host->worksOnMachine()) {
            return $this->accounts->idOnMachine($host->owner_id, $provider);
        }

        return $this->accounts->idFor($host->owner_id, $provider);
    }
}
