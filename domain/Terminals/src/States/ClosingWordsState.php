<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
 * Writes the agent's closing words of a turn in its terminal chat, once a turn; the next prompt starts a turn that may
 * close with the same words.
 */
#[State(AgentRecipient::class, 'terminals.closing_words', isBesideParent: true, uniqueBy: [])]
final class ClosingWordsState extends ActorState
{
    /**
     * The closing words written in this turn, so a stop repeated in one turn writes them once.
     *
     * @var Option<string>
     */
    public Option $writtenWords;

    /**
     * Starts a new turn, which may close with the same words.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->writtenWords = new None();

        return [];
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

        $isEmpty = Option::fromValue($words)->isEmpty();
        $isRepeated = $this->writtenWords->select($words)->isDefined();
        $isNothingNew = $isEmpty || $isRepeated;

        if ($isNothingNew) {
            return;
        }

        foreach (TerminalChat::query()->forAgent($this->actorId)->option() as $chat) {
            $this->writtenWords = new Some($words);

            yield new CreateTerminalMessageCommand($this->actorId, $chat->inbox_id, CreateMessageData::from(['body' => $words]), [], isClosingWords: true);
        }
    }
}
