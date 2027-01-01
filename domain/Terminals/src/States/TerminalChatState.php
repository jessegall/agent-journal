<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\Dto\BesideTask;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\ForgetRunSubjects\ForgetRunSubjectsCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HeldLine;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\TypedPromptReader;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Enums\CutOffCause;
use Domain\Terminals\Events\CopyKeptReported;
use Domain\Terminals\Events\TerminalChatReconnected;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Events\TerminalTurnCutOff;
use Domain\Terminals\Jobs\NameLostSchedules;
use Domain\Terminals\Models\TerminalChat;
use Generator;
use Illuminate\Support\Str;
use Override;

/**
 * The root state of every agent for chats started in a terminal: what the user types in the driver becomes a message
 * of the user in the chat, and the state beside it writes the agent's closing words of a turn.
 */
#[State(AgentActorType::class, 'terminals.root', isRoot: true)]
final class TerminalChatState extends ActorState
{
    /**
     * How many scheduled prompts are remembered, the newest ones.
     */
    private const int SCHEDULED_PROMPTS_LIMIT = 50;

    /**
     * The most characters of a monitor's description or command that are named.
     */
    private const int MONITOR_LENGTH_LIMIT = 200;

    /**
     * The prompts the agent had its driver send itself on a schedule, which come in like typed ones.
     *
     * @var list<string>
     */
    public array $scheduledPrompts = [];

    /**
     * A line for each monitor that went on when the last turn stopped, which a new start of the terminal ends.
     *
     * @var list<string>
     */
    public array $monitors = [];

    public function __construct(
        private readonly StateBuilder $states,
        private readonly TypedPromptReader $prompts,
        private readonly DriverRunStore $runs,
    ) {}

    // ----------[ Lifecycle ]----------

    /**
     * Pushes the state that writes the agent's closing words.
     *
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->states->build(ClosingWordsState::class, [], $this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps the monitors that go on as the turn stops.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): array
    {
        $monitors = array_filter($call->besideTasks, static fn (BesideTask $task): bool => $task->isMonitor);

        $this->monitors = array_values(array_map(self::lineOf(...), $monitors));

        return [];
    }

    /**
     * Writes what the user typed in the driver in the chat as the user's message, which the agent already has. A turn
     * it begins counts for none of the chats that reached the turns before.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, AtomicCommandBatch|ForgetRunSubjectsCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $prompt = trim($call->promptWords());

        if ($this->isScheduled($call, $prompt) || ! $this->prompts->isTyped($prompt, $this->actorId)) {
            return;
        }

        yield from $this->startAnew();

        foreach (TerminalChat::query()->forAgent($this->actorId)->option() as $chat) {
            yield new AtomicCommandBatch($this->writeOf($chat, $prompt));
        }
    }

    /**
     * Remembers the prompts the agent schedules, so none of them is taken for what the user typed.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        $scheduled = $this->prompts->scheduledBy($call, $this->actorId);

        if ($scheduled !== []) {
            $prompts = array_values(array_unique([...$this->scheduledPrompts, ...$scheduled]));

            $this->scheduledPrompts = array_slice($prompts, -self::SCHEDULED_PROMPTS_LIMIT);
        }

        return [];
    }

    // ----------[ Events ]----------

    /**
     * Holds news from the terminal side until the next step of the agent.
     *
     * @param  TerminalNewsReported  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('actorId')]
    public function onTerminalNewsReported(TerminalNewsReported $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new HeldLine($event->source, $event->line);
        }
    }

    /**
     * Notifies the agent of what keeps the copy it asked to remove, and starts it when it does nothing.
     *
     * @param  CopyKeptReported  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onCopyKeptReported(CopyKeptReported $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new WakeLine($event->source, $event->line);
        }
    }

    /**
     * Has the agent go on with the turn that was cut off.
     *
     * @param  TerminalTurnCutOff  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('agentActorId')]
    public function onTerminalTurnCutOff(TerminalTurnCutOff $event): Generator
    {
        if ($event->agentActorId === $this->actorId) {
            yield new WakeLine("turn-cut-off:{$event->terminalChatId}", self::cutOffPrompt($event->cause));
        }
    }

    /**
     * Has the agent learn which monitors ended and check what it scheduled once its terminal started again, as a driver
     * keeps both in its program.
     *
     * @param  TerminalChatReconnected  $event
     * @return Generator<int, NameLostSchedules|ActorState>
     */
    #[ForActor('agentActorId')]
    public function onTerminalChatReconnected(TerminalChatReconnected $event): Generator
    {
        if ($this->monitors !== []) {
            yield $this->states->build(LostMonitorsState::class, ['monitors' => $this->monitors], $this->actorId);

            $this->monitors = [];
        }

        $prompts = $this->scheduledPrompts;

        if ($prompts === []) {
            return;
        }

        $this->scheduledPrompts = [];

        yield new NameLostSchedules($event->terminalChatId, $prompts);
    }

    // ----------[ Internals ]----------

    /**
     * The line that has the agent go on after the cause cut off its turn.
     */
    private static function cutOffPrompt(CutOffCause $cause): string
    {
        return match ($cause) {
            CutOffCause::SignInRefused => __('terminals.prompts.account_change.turn_cut_off'),
            CutOffCause::ProgramEnded => __('terminals.prompts.program_ended.turn_cut_off'),
        };
    }

    /**
     * The line that names a monitor, with its command when it runs one.
     */
    private static function lineOf(BesideTask $task): string
    {
        $described = '- '.self::clipped($task->description);

        return implode(': ', [$described, ...$task->command->map(self::clipped(...))]);
    }

    /**
     * The text on one line, cut where it is long.
     */
    private static function clipped(string $text): string
    {
        return Str::limit(Str::squish($text), self::MONITOR_LENGTH_LIMIT);
    }

    /**
     * Forgets what else reached the turns before in a terminal where no turn runs now.
     *
     * @return Generator<int, ForgetRunSubjectsCommand>
     */
    private function startAnew(): Generator
    {
        foreach ($this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open()) as $run) {
            if ($run->type->is(DriverRunType::Terminal) && ! $run->isInTurn) {
                yield new ForgetRunSubjectsCommand($run->id);
            }
        }
    }

    /**
     * Whether the agent scheduled the prompt itself, so the user did not type it.
     */
    private function isScheduled(HookCall $call, string $prompt): bool
    {
        return $call->isScheduledPrompt() || in_array($prompt, $this->scheduledPrompts, true);
    }

    /**
     * The command that writes the prompt in the chat as its owner, with the agent as its reader.
     *
     * @param  TerminalChat  $chat
     * @param  string  $prompt
     * @return Generator<int, CreateTerminalMessageCommand>
     */
    private function writeOf(TerminalChat $chat, string $prompt): Generator
    {
        yield new CreateTerminalMessageCommand($chat->owner_id, $chat->inbox_id, CreateMessageData::new($prompt), [
            $this->actorId,
        ]);
    }
}
