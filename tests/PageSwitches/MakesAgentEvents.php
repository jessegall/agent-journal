<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Commands\CancelAccountLogin\CancelAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode\SubmitAccountLoginCodeCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\RecordAgentBranch\RecordAgentBranchCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\LookForUntakenNews;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\UntakenNewsState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTypedSettings\RecordTypedSettingsCommand;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;
use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Makes what happens to an agent, its runs and its account happen.
 */
trait MakesAgentEvents
{
    /**
     * The chat each event happens in, by the name of the event.
     *
     * @var array<string, string>
     */
    private array $eventChatIds = [];

    /**
     * The actor id of the agent the event happens to: the one it names, that of the chat, or else that of a new chat.
     */
    private function agentActorIdOf(PageEvent $event): string
    {
        return $event->actorId()->getOrCall(fn (): string => $this->agentIn($this->chatOf($event))->actorId());
    }

    /**
     * The chat the event happens in: that of the page, or else a new one.
     */
    private function chatOf(PageEvent $event): string
    {
        return $this->eventChatIds[$event->name] ??= $event->idOf('inbox')->getOrCall($this->chat(...));
    }

    /**
     * A run of the agent for the chat by its id: of a terminal for an agent on the machine of its user, else of one turn.
     */
    private function runIn(string $chatId, Actor $agent, string $token): string
    {
        $type = $this->hasLocalAgent ? DriverRunType::Terminal : DriverRunType::Turn;

        return $this->startChatRun($agent, $chatId, $token, TerminalDriver::class, $type);
    }

    /**
     * An agent that gets another name, another model and another branch.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function agentEvents(PageEvent $event): Generator
    {
        $actorId = $this->agentActorIdOf($event);

        // What a task shows of agents is where the one that has it works.
        foreach ($event->idOf('task') as $taskId) {
            $agentId = Agent::query()->forActorIds([$actorId])->value('id');

            $this->dispatch(new AssignTaskCommand($taskId, AssignTaskData::new($agentId)));

            yield 'an agent gets the task';
        }

        foreach (Agent::query()->forActorIds([$actorId])->get() as $agent) {
            if ($agent->parent_id->isDefined()) {
                yield from $this->startedAgentEvents($event);

                continue;
            }

            $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Grace')));

            yield 'an agent gets another name';

            $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(effort: 'high')));

            yield 'an agent thinks harder';

            $changes = [
                'an agent gets another model' => UpdateAgentData::new(model: self::otherModelOf($agent)),
                'an agent gets another window' => UpdateAgentData::new(compactWindow: 150_000),
                'an agent is kept' => UpdateAgentData::new(isKept: true),
                'an agent takes no new tasks' => UpdateAgentData::new(takesNewTasks: false),
            ];

            // Codex compacts at no other size than its own.
            if (str_contains($agent->driver, 'Codex')) {
                unset($changes['an agent gets another window']);
            }

            foreach ($changes as $happening => $change) {
                $this->dispatch(new UpdateAgentCommand($agent->id, $change));

                yield $happening;
            }

            $this->dispatch(new RecordAgentBranchCommand($agent->id, 'fix/login'));

            yield 'an agent works on a branch';

            if ($this->hasLocalAgent) {
                return;
            }

            $accountId = $this->codexAccount("Used {$this->made}");

            $this->useAccount($accountId);

            yield 'another account is used';

            $data = SwitchAgentAccountData::new('gpt-6-luna', 'high');

            $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));

            yield 'an agent goes on with another account';

            // One whose program stays open takes it once that starts again.
            $this->dispatch(new TakeChosenAccountCommand($agent->id));

            yield 'an agent takes the account that was chosen';
        }
    }

    /**
     * An agent that is connected and takes none of its news for too long.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function untakenNewsEvents(PageEvent $event): Generator
    {
        $actorId = $this->agentActorIdOf($event);
        $data = HoldAgentNoticeData::new('notice:1', 'Something waits for you.');

        $this->dispatch(new StartWithNoticeCommand($actorId, $data));
        $this->travel(11)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($actorId));

        // The queue of a test runs a look at once, too early to count, so the one that is pending is run again.
        foreach ($this->pendingLooksOf($actorId) as $look) {
            $this->app->call([$look, 'handle']);
        }

        yield 'an agent takes no news';

        // Taken back again, so the events that follow find the agent as they did before.
        foreach ($this->untakenStatesOf($actorId) as $state) {
            $this->dispatch(new WithdrawAgentNoticeCommand($actorId, array_keys($state->news)));
        }

        yield 'an agent takes its news again';
    }

    /**
     * The looks at untaken news the agent of the actor waits for.
     *
     * @return list<LookForUntakenNews>
     */
    private function pendingLooksOf(string $actorId): array
    {
        $looks = [];

        foreach ($this->untakenStatesOf($actorId) as $state) {
            foreach ($state->lookAt as $dueAt) {
                $looks[] = new LookForUntakenNews($actorId, CarbonImmutable::parse($dueAt));
            }
        }

        return $looks;
    }

    /**
     * The states that keep the news the agent of the actor has not taken.
     *
     * @return list<UntakenNewsState>
     */
    private function untakenStatesOf(string $actorId): array
    {
        $frames = $this->app->make(KnownFrameReader::class)->statesLikeEach([$actorId], UntakenNewsState::class);

        return array_merge([], ...array_values($frames));
    }

    /**
     * An agent that starts, fails to and then does.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function agentStartEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);
        $actorId = $this->agentActorIdOf($event);
        $steps = [StartStep::MakeContainer];

        $startingObservation = StartObservation::running($steps, StartCause::First);

        $this->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $startingObservation));

        yield 'an agent starts';

        $failedObservation = StartObservation::failed(new StartFailureData('No room.'), $steps);

        $this->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $failedObservation));

        yield 'an agent could not start';

        $this->dispatch(new RecordAgentStartCommand($actorId, $inboxId, StartObservation::finished()));

        yield 'an agent started';
    }

    /**
     * An agent that waits for a command.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function agentWaitEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $agent = $this->app->make(ActorResolver::class)->actorOf($this->agentActorIdOf($event));
        $processId = $this->backgroundProcessOf($agent, $chatId, 'the tests', 'make');

        yield 'an agent starts a command';

        $this->asActor($agent, fn () => $this->dispatch(new AwaitProcessCommand($processId, new Some($chatId))));

        yield 'an agent waits for it';
    }

    /**
     * A run of an agent: it starts, takes a prompt, uses a tool, ends its turn, and is asked to stop before it ends.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function runEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $agent = $this->app->make(ActorResolver::class)->actorOf($this->agentActorIdOf($event));

        foreach ($this->openRunsIn($chatId, $agent) as $run) {
            yield from $this->workOfStartedAgent($run->id);
        }

        $runId = $this->runIn($chatId, $agent, Str::random());

        yield 'a run starts';

        $this->play($runId, 'claude', 'prompt');

        yield 'a turn starts';

        $origin = new RunOrigin($runId, $agent->actorId(), InboxSubject::of($chatId));

        $piece = new TurnTextPiece(DriverTextType::Reply, 1, 1, 'So far', now()->toImmutable());

        $this->app->make(AgentTextFeed::class)->receive($origin, $piece);

        yield 'an agent writes some words';

        $this->play($runId, 'claude', 'shell command');

        yield 'an agent uses a tool';

        $this->play($runId, 'claude', 'stop');

        yield 'a turn ends';

        $this->dispatch(new StopDriverRunCommand($runId));

        yield 'a user stops a run';

        $this->dispatch(new EndDriverRunCommand($runId, contextPercent: new Some(40)));

        yield 'a run ends';
    }

    /**
     * A model that is typed in the terminal of the chat.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function terminalSettingsEvents(PageEvent $event): Generator
    {
        $chat = TerminalChat::query()->inInbox($this->chatOf($event))->sole();

        $this->dispatch(new RecordTypedSettingsCommand($chat->id, new Some('opus')));

        yield 'a model is typed in a terminal';
    }

    /**
     * A terminal that requests to go on with a closed chat, and is allowed.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function terminalWaitEvents(PageEvent $event): Generator
    {
        $chat = TerminalChat::query()->inInbox($this->chatOf($event))->sole();

        $this->dispatch(new EndDriverRunCommand($chat->driver_run_id));

        yield 'a terminal closes';

        $requestData = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', 'a-secret'), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $requestData));

        yield 'a terminal waits to go on with a chat';

        $allowedData = AllowTerminalChatContinuationData::new('ABC123');

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $allowedData));

        yield 'a user allows the terminal';
    }

    /**
     * Whether an agent was started in the chat; one that is about a script has none.
     */
    private function hasStartedAgent(string $chatId): bool
    {
        return Agent::query()->inSubject(InboxSubject::of($chatId))->exists();
    }

    /**
     * The runs of the agent for the chat that have not ended.
     *
     * @param  string  $chatId
     * @param  Actor  $agent
     * @return Collection<int, DriverRun>
     */
    private function openRunsIn(string $chatId, Actor $agent): Collection
    {
        return DriverRun::query()->forOrigin($agent->actorId(), InboxSubject::of($chatId))->notEnded()->get();
    }

    /**
     * The agent the one of the chat started, which changes a file and runs a command.
     *
     * @param  string  $runId
     * @return Generator<int, string>
     */
    private function workOfStartedAgent(string $runId): Generator
    {
        $file = [
            'file_path' => self::RUN_FOLDER.'/notes.md',
            'content' => 'one',
        ];

        $request = [
            'tool_name' => 'Write',
            'tool_use_id' => 'toolu-of-started',
            'tool_input' => $file,
        ];

        $this->play($runId, 'claude', 'subagent tool call', $this->childKey, $request);

        yield 'a started agent uses a tool';

        $this->play($runId, 'claude', 'subagent tool call', $this->childKey, [
            ...$request,
            'hook_event_name' => 'PostToolUse',
            'tool_response' => [
                'type' => 'create',
                'filePath' => $file['file_path'],
                'content' => 'one',
                'structuredPatch' => [],
            ],
        ]);

        yield 'a started agent changes a file';

        $this->play($runId, 'claude', 'shell command', $this->childKey, ['agent_id' => $this->childKey]);

        yield 'a started agent runs a command';
    }

    /**
     * An agent that changes a file.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function fileChangeEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $runId = $this->runIn($chatId, $this->agentIn($chatId), Str::random());

        yield 'a run starts';

        $line = FileChangeEntryData::from([
            'type' => FileChangeEntryData::ADDED,
            'text' => 'new line',
        ]);

        $change = new FileChangeData('notes.md', FileChangeType::Update, 1, 0, [$line]);

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new([$change])));

        yield 'an agent changes a file';
    }

    /**
     * An actor that comes online and goes away.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function presenceEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $actorId = $this->agentActorIdOf($event);
        $agent = $this->app->make(ActorResolver::class)->actorOf($actorId);

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->send($chatId, 'It is done.'));

        $this->play($this->runIn($chatId, $agent, Str::random()), 'claude', 'prompt');

        yield 'a turn starts';

        $this->dispatch(new RecordActorPresenceCommand($actorId));

        yield 'an agent comes online';

        $this->dispatch(new MarkActorOfflineCommand($actorId));

        yield 'an agent goes offline';

        foreach (TerminalChat::query()->forAgent($actorId)->get() as $terminalChat) {
            $this->dispatch(new RecordActorPresenceCommand($actorId));
            $this->dispatch(new DisconnectTerminalChatCommand($terminalChat->id));

            yield 'a terminal is closed';
        }
    }

    /**
     * An agent another one started, which is deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function goneAgentEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);

        if (! $this->hasStartedAgent($chatId)) {
            $this->childKey = Str::random();

            $agent = $this->agentIn($chatId);
            $runId = $this->openRunsIn($chatId, $agent)->pluck('id')->first() ?? $this->runIn($chatId, $agent, Str::random());

            $this->play($runId, 'claude', 'subagent start', $this->childKey);

            yield 'an agent starts another one';
        }

        $child = $this->newestChildIn($chatId);

        foreach ($this->openRunsIn($chatId, $this->agentIn($chatId)) as $run) {
            $this->play($run->id, 'claude', 'subagent stop', $this->childKey);
        }

        $this->dispatch(new DeleteAgentCommand($child->id, DeleteAgentData::new(isForced: true)));

        yield 'a started agent is deleted';
    }

    /**
     * The agent the event is about is deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function deletedAgentEvents(PageEvent $event): Generator
    {
        $actorId = $this->agentActorIdOf($event);

        foreach (Agent::query()->forActorIds([$actorId])->get() as $agent) {
            $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(isForced: true)));

            yield 'the agent is deleted';
        }
    }

    /**
     * An agent the one of the chat starts, beside those that work already: another run of its own would end them.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function addedAgentEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $agent = $this->agentIn($chatId);
        $openRunIds = $this->openRunsIn($chatId, $agent)->pluck('id');
        $runId = $openRunIds->first() ?? $this->runIn($chatId, $agent, Str::random());

        $this->play($runId, 'claude', 'subagent start', Str::random());

        yield 'an agent starts another one';
    }

    /**
     * An agent another one started, which goes to work.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function startedAgentEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);

        if (! $this->hasStartedAgent($chatId)) {
            return;
        }

        $child = $this->newestChildIn($chatId);

        $this->dispatch(new RecordAgentBranchCommand($child->id, 'fix/login'));

        yield 'a started agent works on a branch';

        $words = WorkWords::message('Found it.', true);

        $this->dispatch(new RecordWorkMessageCommand($child->id, $words, InboxSubject::of($chatId)));

        yield 'a started agent writes';

        foreach ($this->openRunsIn($chatId, $this->agentIn($chatId)) as $run) {
            $this->play($run->id, 'claude', 'subagent stop', $this->childKey);

            yield 'a started agent is done';
        }

        $actor = $this->app->make(ActorResolver::class)->actorOf($child->actorId);

        $this->startChatRun($actor, $chatId, Str::random());

        yield 'a started agent goes to work';

        $runId = $this->runIn($chatId, $this->agentIn($chatId), Str::random());
        $childKey = Str::random();

        $this->play($runId, 'claude', 'subagent start', $childKey);

        yield 'an agent starts another one';

        $this->play($runId, 'claude', 'subagent stop', $childKey);

        yield 'that one is done';

    }

    /**
     * A command an agent runs in the background, which starts and is stopped.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function processEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $agent = $this->app->make(ActorResolver::class)->actorOf($this->agentActorIdOf($event));

        $processId = $event->idOf('process')
            ->orElse($event->idOf('terminal'))
            ->getOrCall(fn (): string => $this->backgroundProcessOf($agent, $chatId, 'more tests', 'make'));

        yield 'an agent starts a command';

        if ($this->isRunning($processId)) {
            $this->dispatch(new StopProcessCommand($processId));

            yield 'a command is stopped';
        }

        if ($this->isRunning($processId)) {
            $this->finishProcess($processId, 1);

            yield 'a command ends';
        }
    }

    /**
     * Another model the driver of the agent has.
     */
    private static function otherModelOf(Agent $agent): string
    {
        if (str_contains($agent->driver, 'Codex')) {
            return 'gpt-6-luna';
        }

        return 'opus';
    }

    /**
     * Whether the command still runs; one that has ended is not stopped or ended again.
     */
    private function isRunning(string $processId): bool
    {
        return Process::query()->findOrFail($processId)->isRunning();
    }

    /**
     * Reports how much of the subscription of the account is used.
     */
    private function useAccount(string $accountId): void
    {
        $limit = new UsageLimitData(300, 40, now()->toImmutable()->addHour(), now()->toImmutable());

        $this->dispatch(new RecordUsageLimitsCommand($accountId, RecordUsageLimitsData::new([$limit])));
    }

    /**
     * A sign-in of an account that shows its address, gets a code and is stopped.
     *
     * @return Generator<int, string>
     */
    private function accountLoginEvents(): Generator
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $data = StartAccountLoginData::new(new ClaudeAccountProvider());
        $login = $this->dispatch(new StartAccountLoginCommand($data));

        yield 'a sign-in starts';

        $challenge = LoginChallengeData::new('https://claude.ai/oauth/authorize?z-FAKE');

        $this->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));

        yield 'a sign-in shows its address';

        $this->dispatch(new SubmitAccountLoginCodeCommand($login->id, 'fake-code'));

        yield 'a code is entered';

        $this->dispatch(new CancelAccountLoginCommand($login->id));

        yield 'a sign-in is stopped';
    }

    /**
     * The chat of a terminal, which is renewed, closed and deleted.
     *
     * @return Generator<int, string>
     */
    private function terminalChatEvents(): Generator
    {
        [$chatId] = $this->terminalChat();

        yield 'a terminal starts a chat';

        $chat = TerminalChat::query()->inInbox($chatId)->sole();

        $this->dispatch(new RenewTerminalChatConnectionCommand($chat->id));

        yield 'a terminal keeps its connection';

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        yield 'a terminal is closed';
    }

    /**
     * An account that gets another name and is used.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function accountEvents(PageEvent $event): Generator
    {
        $accountId = $event->idOf('account')->getOrCall(fn (): string => $this->codexAccount('Spare'));

        yield 'an account is made';

        $this->dispatch(new UpdateAccountCommand($accountId, UpdateAccountData::new(label: 'Work')));

        yield 'an account gets another name';

        $data = UpdateAccountData::new(deliveryMethod: DeliveryMethod::Queue);

        $this->dispatch(new UpdateAccountCommand($accountId, $data));

        yield 'an account gets another way to deliver';

        $this->dispatch(new ShareAccountCommand($accountId, true));

        yield 'an account is shared';

        $this->dispatch(new ShareAccountCommand($accountId, false));

        yield 'an account is no longer shared';

        $this->dispatch(new RecordAccountUsageCommand($accountId, RecordAccountUsageData::new(5000)));

        yield 'an account is used';

        // The first account of the driver a profile prefers changes what the profile runs on.
        $this->profile();

        yield 'a profile that prefers another driver is made';

        $this->heldAccount(new ClaudeAccountProvider(), 'Spare Claude');

        yield 'an account of the preferred driver is made';
    }
}
