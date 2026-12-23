<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Support\AnsweredMessageReader;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TypedPromptReader;
use Generator;

/**
 * Writes what the agent wrote in a turn in its terminal chat as one message, once a turn; the next prompt starts a turn
 * that may close with the same words.
 */
#[State(AgentActorType::class, 'terminals.closing_words', uniqueBy: new Some([]))]
final class ClosingWordsState extends ActorState
{
    /**
     * How many of the newest messages of the chat are searched for words the agent closed with before.
     */
    private const int SEARCHED_MESSAGES_LIMIT = 10;

    /**
     * The closing words written in this turn, so a stop repeated in one turn writes them once.
     *
     * @var Option<string>
     */
    public Option $writtenWords;

    /**
     * Whether the agent answered in the journal with its tool and did no other work since: what it closes with then
     * only repeats that it answered.
     */
    public bool $hasJustAnswered = false;

    /**
     * Whether a user typed what the turn answers; the journal started it otherwise, such as for another agent's message.
     */
    public bool $isTyped = true;

    /**
     * The messages the journal gave the agent to start this turn, in their order; none for a typed prompt.
     *
     * @var list<string>
     */
    public array $givenMessageIds = [];

    public function __construct(
        private readonly CurrentRun $run,
        private readonly RunTextLog $texts,
        private readonly TypedPromptReader $prompts,
        private readonly InboxesApi $inboxes,
        private readonly ActorResolver $actors,
        private readonly DriverRunStore $runs,
        private readonly AnsweredMessageReader $answered,
    ) {}

    // ----------[ Hooks ]----------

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
        $this->hasJustAnswered = false;
        $this->isTyped = $this->prompts->isTyped(trim((string) $call->promptText()), $this->actorId);
        $this->givenMessageIds = $this->messageIdsGivenBy($call);

        return [];
    }

    /**
     * Notes an answer the agent sent with its tool, and work it did after one.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        if ($this->isAnswerInChat($call)) {
            $this->hasJustAnswered = true;
        } elseif (! $call->toolType->isAlwaysAllowed()) {
            $this->hasJustAnswered = false;
        }

        return [];
    }

    /**
     * Writes the texts of the agent's turn, the closing words last, in the chat as the agent's message, once: the reply
     * of its turn when the agent may stop. Words that only close an answer sent with a tool stay in the terminal.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, OnDelivery|AtomicCommandBatch>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $words = $this->wordsOf($call);

        $isEmpty = Option::fromValue($words)->isEmpty();
        $isRepeated = $this->writtenWords->select($words)->isDefined();
        $isNothingNew = $isEmpty || $isRepeated;

        if ($isNothingNew) {
            return;
        }

        foreach (TerminalChat::query()->forAgent($this->actorId)->option() as $chat) {
            $this->writtenWords = new Some($words);

            $body = $this->bodyOf($chat, $words);

            if (Option::fromValue($body)->isEmpty() || $this->hasJustAnswered) {
                $this->closeTurn();

                return;
            }

            foreach ($this->questionOfAgent($chat) as $question) {
                yield new AtomicCommandBatch($this->answerTo($question, $body));

                return;
            }

            yield new OnDelivery(
                fn (): array => [$this->batchOf($chat->inbox_id, $body, isTurnReply: true)],
                otherwise: new Some(fn (): array => [$this->batchOf($chat->inbox_id, $body, isTurnReply: false)]),
            );
        }
    }

    // ----------[ Internals ]----------

    /**
     * The messages the prompt gives the agent; none for a prompt a user typed.
     *
     * @param  HookCall  $call
     * @return list<string>
     */
    private function messageIdsGivenBy(HookCall $call): array
    {
        if ($this->isTyped) {
            return [];
        }

        return MessageTextWriter::messageIdsIn((string) $call->promptText());
    }

    /**
     * The words the agent closes its turn with: those of a stop the journal refused before, when it stops again without
     * words, as it has to after it kept a memory.
     */
    private function wordsOf(HookCall $call): string
    {
        $words = trim((string) $call->closingWords());

        if (Option::fromValue($words)->isDefined()) {
            return $words;
        }

        return $this->refusedWords();
    }

    /**
     * The words of the stop the journal refused just before; empty when it refused none.
     */
    private function refusedWords(): string
    {
        return $this->run->origin()->flatMap($this->runs->wordsOfRefusedStop(...))->map(trim(...))->getOrElse('');
    }

    /**
     * The words of a refused stop that stand in no message yet, as a refusal of another state ends the walk before this
     * one gets the stop; empty when they are among the texts or the words the agent closes with now.
     *
     * @param  TerminalChat  $chat
     * @param  list<string>  $texts
     * @return string
     */
    private function lostWordsOf(TerminalChat $chat, array $texts): string
    {
        $refused = $this->refusedWords();

        if (Option::fromValue($refused)->isEmpty()) {
            return '';
        }

        $messages = $this->inboxes->findMessages(
            MessageFilters::inInbox($chat->inbox_id)->last(self::SEARCHED_MESSAGES_LIMIT),
        );

        $bodies = $messages->values()
            ->filter(fn (MessageContract $message): bool => $message->actorId === $this->actorId)
            ->map(static fn (MessageContract $message): string => $message->body)
            ->all();

        $isKnown = array_any([...$bodies, ...$texts], str_contains(?, $refused));

        if ($isKnown) {
            return '';
        }

        return $refused;
    }

    /**
     * Whether the agent sent a message in this chat with its tool; one to another agent is none, nor is one that failed.
     */
    private function isAnswerInChat(HookCall $call): bool
    {
        return TerminalChat::query()->forAgent($this->actorId)->option()
            ->filter(static fn (TerminalChat $chat): bool => $call->isMessageTo($chat->inbox_id))
            ->isDefined();
    }

    /**
     * The question of another agent the turn answers: the last message the journal gave the agent to start the turn when
     * no user typed it, or else the last it read, in an inbox beside its chat, that answers nothing itself.
     *
     * @param  TerminalChat  $chat
     * @return Option<MessageContract>
     */
    private function questionOfAgent(TerminalChat $chat): Option
    {
        if ($this->isTyped) {
            return new None();
        }

        $questions = $this->inboxes->findMessages($this->startingMessages())->values()
            ->filter(fn (MessageContract $message): bool => $message->actorId !== $this->actorId
                && $message->inboxId !== $chat->inbox_id
                && $message->quotedMessage()->isEmpty());

        return Option::fromValue($questions->last());
    }

    /**
     * The messages the journal gave the agent to start this turn; the last it read when it gave none.
     */
    private function startingMessages(): MessageFilters
    {
        $filters = MessageFilters::acrossInboxes()->withQuoteAndFiles();

        if ($this->givenMessageIds !== []) {
            return $filters->only($this->givenMessageIds);
        }

        return $filters->seenBy($this->actors->actorOf($this->actorId))->last(1);
    }

    /**
     * The command that answers the agent with the words, and closes the turn.
     *
     * @param  MessageContract  $question
     * @param  string  $words
     * @return Generator<int, CreateTerminalMessageCommand>
     */
    private function answerTo(MessageContract $question, string $words): Generator
    {
        foreach (self::partsOf($words) as $part) {
            yield new CreateTerminalMessageCommand(
                $this->actorId,
                $question->inboxId,
                CreateMessageData::new($part),
                [],
                repliesToMessageId: new Some($question->id),
            );
        }

        $this->closeTurn();
    }

    /**
     * Every text of the turn in its order, the closing words last. What stands in a message already, as someone else wrote
     * in the chat meanwhile, is left out.
     */
    private function bodyOf(TerminalChat $chat, string $closingWords): string
    {
        $texts = $this->run->origin()->map($this->texts->textsOf(...))->getOrElse([]);

        $closing = $this->run->origin()
            ->map($this->texts->unwrittenPartOf(?, $closingWords))
            ->getOrElse($closingWords);

        $isLastTextCut = $texts !== [] && str_starts_with($closing, array_last($texts));

        if ($isLastTextCut) {
            array_pop($texts);
        }

        $lost = $this->lostWordsOf($chat, [...$texts, $closing]);

        $filled = array_filter(
            [$lost, ...$texts, $closing],
            static fn (string $text): bool => Option::fromValue($text)->isDefined(),
        );

        return implode("\n\n", $filled);
    }

    /**
     * The write of the words in the inbox, in the transaction of the hook: the words count as written only when it succeeds.
     */
    private function batchOf(string $inboxId, string $words, bool $isTurnReply): AtomicCommandBatch
    {
        return new AtomicCommandBatch($this->writeOf($inboxId, $words, $isTurnReply));
    }

    /**
     * The command that writes the words in the inbox as the agent; those of a subagent are its answer to what it
     * received last of its parent, unless it goes on.
     *
     * @param  string  $inboxId
     * @param  string  $words
     * @param  bool  $isTurnReply
     * @return Generator<int, CreateTerminalMessageCommand>
     */
    private function writeOf(string $inboxId, string $words, bool $isTurnReply): Generator
    {
        $answeredId = $this->answered->answeredBy($inboxId, $this->actorId)->filter(static fn (): bool => $isTurnReply);

        foreach (self::partsOf($words) as $part) {
            yield new CreateTerminalMessageCommand(
                $this->actorId,
                $inboxId,
                CreateMessageData::new($part),
                [],
                $isTurnReply,
                $answeredId,
            );
        }

        $this->closeTurn();
    }

    /**
     * The words in pieces a message holds, in their order, each ending at a paragraph where one fits.
     *
     * @param  string  $words
     * @return list<string>
     */
    private static function partsOf(string $words): array
    {
        $parts = [];
        $rest = $words;

        while (mb_strlen($rest) > CreateMessageData::BODY_LENGTH_LIMIT) {
            $piece = mb_substr($rest, 0, CreateMessageData::BODY_LENGTH_LIMIT);
            $paragraph = mb_strrpos($piece, "\n\n");
            $length = $paragraph === false || $paragraph === 0 ? CreateMessageData::BODY_LENGTH_LIMIT : $paragraph;

            $parts[] = mb_substr($rest, 0, $length);

            $rest = ltrim(mb_substr($rest, $length));
        }

        return [...$parts, $rest];
    }

    /**
     * Lets go of the turn's texts, which stand in a message now.
     */
    private function closeTurn(): void
    {
        $closingWords = $this->writtenWords->getOrElse('');

        foreach ($this->run->origin() as $origin) {
            $this->texts->close($origin, $closingWords);
        }
    }
}
