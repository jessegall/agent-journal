<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\TypedPromptReader;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Events\TerminalChatReconnected;
use Domain\Terminals\Jobs\NameLostSchedules;
use Domain\Terminals\Models\TerminalChat;
use Generator;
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
     * The prompts the agent had its driver send itself on a schedule, which come in like typed ones.
     *
     * @var list<string>
     */
    public array $scheduledPrompts = [];

    public function __construct(
        private readonly StateBuilder $states,
        private readonly TypedPromptReader $prompts,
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

    // ----------[ Events ]----------

    /**
     * Has the agent check what it scheduled once its terminal started again, as a driver keeps that in its session.
     *
     * @param  TerminalChatReconnected  $event
     * @return Generator<int, NameLostSchedules>
     */
    #[ForActor('agentActorId')]
    public function onTerminalChatReconnected(TerminalChatReconnected $event): Generator
    {
        $prompts = $this->scheduledPrompts;

        if ($prompts === []) {
            return;
        }

        $this->scheduledPrompts = [];

        yield new NameLostSchedules($event->terminalChatId, $prompts);
    }

    // ----------[ Hooks ]----------

    /**
     * Writes what the user typed in the driver in the chat as the user's message, which the agent already has.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, AtomicCommandBatch>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $prompt = trim((string) $call->promptText());

        if ($this->isScheduled($call, $prompt) || ! $this->prompts->isTyped($prompt, $this->actorId)) {
            return;
        }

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
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        $scheduled = $this->prompts->scheduledBy($call, $this->actorId);

        if ($scheduled !== []) {
            $prompts = array_values(array_unique([...$this->scheduledPrompts, ...$scheduled]));

            $this->scheduledPrompts = array_slice($prompts, -self::SCHEDULED_PROMPTS_LIMIT);
        }

        return [];
    }

    // ----------[ Internals ]----------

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
