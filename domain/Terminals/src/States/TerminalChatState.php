<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Generator;

/**
 * The root state of every agent for chats started in a terminal: what the user types in the program becomes a message
 * of the user in the chat, and the agent's closing words of a turn become a message of the agent.
 */
#[State(AgentRecipient::class, 'terminals.root', isRoot: true)]
final class TerminalChatState extends ActorState
{
    /**
     * The start of a prompt that is the journal speaking, or the program's own feedback, never the user.
     */
    private const array NOT_TYPED_STARTS = [
        '[journal]',
        '<task-notification>',
    ];

    /**
     * What a prompt holds when the program put its own reminder in it.
     */
    private const string REMINDER_MARK = '<system-reminder>';

    /**
     * The closing words last written in the chat, so a stop repeated in one turn writes them once.
     */
    public string $lastWrittenWords = '';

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

        foreach (TerminalChat::query()->ofAgent($this->actorId)->option() as $chat) {
            yield new CreateTerminalMessageCommand($chat->owner_id, $chat->inbox_id, CreateMessageData::from(['body' => $prompt]), [$this->actorId]);
        }
    }

    /**
     * Writes the closing words of the agent's turn in the chat as the agent's message, once.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, CreateTerminalMessageCommand>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $words = trim((string) $call->closingWords());

        $isEmpty = $words === '';
        $isRepeated = $words === $this->lastWrittenWords;
        $isNothingNew = $isEmpty || $isRepeated;

        if ($isNothingNew) {
            return;
        }

        foreach (TerminalChat::query()->ofAgent($this->actorId)->option() as $chat) {
            $this->lastWrittenWords = $words;

            yield new CreateTerminalMessageCommand($this->actorId, $chat->inbox_id, CreateMessageData::from(['body' => $words]), [], isClosingWords: true);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the prompt is empty, a journal notice, the program's feedback or the line the journal typed to prompt the
     * program, so the user did not write it.
     */
    private function isNotTyped(string $prompt): bool
    {
        $isEmpty = $prompt === '';
        $isReminder = str_contains($prompt, self::REMINDER_MARK);
        $isNotice = $isEmpty || $isReminder;

        if ($isNotice) {
            return true;
        }

        $typedLine = __('agents.states.held_notices.wake');

        if (str_contains($prompt, $typedLine)) {
            return true;
        }

        return array_any(self::NOT_TYPED_STARTS, static fn (string $start): bool => str_starts_with($prompt, $start));
    }
}
