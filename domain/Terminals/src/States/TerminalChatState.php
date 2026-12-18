<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Actors\ActorProgramReader;
use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateBuilder;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Generator;
use Override;

/**
 * The root state of every agent for chats started in a terminal: what the user types in the program becomes a message
 * of the user in the chat, and the state beside it writes the agent's closing words of a turn.
 */
#[State(AgentRecipient::class, 'terminals.root', isRoot: true)]
final class TerminalChatState extends ActorState
{
    /**
     * The start of a prompt that is the journal speaking, never the user.
     */
    private const string JOURNAL_START = '[journal]';

    public function __construct(
        private readonly StateBuilder $states,
        private readonly ActorProgramReader $programs,
        private readonly ActorResolver $actors,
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
     * Writes what the user typed in the program in the chat as the user's message, which the agent already has.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, CreateTerminalMessageCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $prompt = trim((string) $call->promptText());

        if ($this->isNotTyped($prompt)) {
            return;
        }

        foreach (TerminalChat::query()->forAgent($this->actorId)->option() as $chat) {
            yield new CreateTerminalMessageCommand($chat->owner_id, $chat->inbox_id, CreateMessageData::from(['body' => $prompt]), [$this->actorId]);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the prompt is empty, a journal notice, the program's own feedback or the line the journal typed to prompt
     * the program, so the user did not write it.
     */
    private function isNotTyped(string $prompt): bool
    {
        $typedLine = __('agents.states.held_notices.wake');
        $isJournalLine = str_starts_with($prompt, self::JOURNAL_START) || str_contains($prompt, $typedLine);

        if (Option::fromText($prompt)->isEmpty() || $isJournalLine) {
            return true;
        }

        foreach ($this->programs->providerOf($this->actors->actorOf($this->actorId)) as $provider) {
            return self::isFeedbackOf($provider, $prompt);
        }

        return false;
    }

    /**
     * Whether the provider's hook protocol reads the prompt as its program's own feedback.
     */
    private static function isFeedbackOf(AccountProvider $provider, string $prompt): bool
    {
        return $provider->hookProtocol()::isProgramFeedback($prompt);
    }
}
