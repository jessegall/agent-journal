<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\RunDeliveries;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\InboxSubject;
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
        private readonly TurnQuestionReader $questions,
        private readonly DriverRunStore $runs,
        private readonly AnsweredMessageReader $answered,
        private readonly RunDeliveries $deliveries,
        private readonly OutsiderReader $outsiders,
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
        $this->isTyped = $this->prompts->isTyped(trim((string) $call->promptText()), $this->actorId);
        $this->givenMessageIds = $this->messageIdsGivenBy($call);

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

            $subject = InboxSubject::of($chat->inbox_id);
            $hasJustAnswered = $this->deliveries->hasJustAnswered($subject) || $this->isClosingReply($words);
            $questions = $this->questionOfAgent($chat);
            $inboxId = $questions->map(self::inboxOf(...))->getOrElse($chat->inbox_id);
            $body = $this->bodyIn($inboxId, $chat, $words, $hasJustAnswered);

            if (Option::fromValue($body)->isEmpty()) {
                $this->closeTurn();

                return;
            }

            foreach ($questions as $question) {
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
     * Whether these are the words of a refused stop that only closed an answer the agent sent with a tool.
     */
    private function isClosingReply(string $words): bool
    {
        return $this->run->origin()->filter($this->deliveries->isClosingReply(?, $words))->isDefined();
    }

    /**
     * The words of a refused stop that stand in no message yet, as a refusal of another state ends the walk before this
     * one gets the stop; empty when they are among the texts or the words the agent closes with now, or only closed an
     * answer.
     *
     * @param  TerminalChat  $chat
     * @param  list<string>  $texts
     * @return string
     */
    private function lostWordsOf(TerminalChat $chat, array $texts): string
    {
        $refused = $this->refusedWords();

        if (Option::fromValue($refused)->isEmpty() || $this->isClosingReply($refused)) {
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
     * The question the turn answers in an inbox beside the agent's chat; none for a turn a user typed.
     *
     * @param  TerminalChat  $chat
     * @return Option<MessageContract>
     */
    private function questionOfAgent(TerminalChat $chat): Option
    {
        if ($this->isTyped) {
            return new None();
        }

        return $this->questions->questionFor($this->actorId, $chat->inbox_id, $this->givenMessageIds);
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
     * The inbox the question stands in.
     */
    private static function inboxOf(MessageContract $question): string
    {
        return $question->inboxId;
    }

    /**
     * What the turn leaves in the inbox: every text of it, or only the closing words where someone of another journal
     * reads along; empty when the agent just answered there.
     */
    private function bodyIn(string $inboxId, TerminalChat $chat, string $closingWords, bool $hasJustAnswered): string
    {
        if (! $this->outsiders->isIn($inboxId)) {
            return $this->bodyOf($chat, $closingWords, $hasJustAnswered);
        }

        return $hasJustAnswered ? '' : $closingWords;
    }

    /**
     * Every text of the turn in its order, the closing words last. What stands in a message already, as someone else wrote
     * in the chat meanwhile, is left out, and so is a text another holds.
     */
    private function bodyOf(TerminalChat $chat, string $closingWords, bool $hasJustAnswered): string
    {
        $texts = $this->run->origin()->map($this->texts->textsOf(...))->getOrElse([]);

        $closing = $this->run->origin()
            ->map($this->texts->unwrittenPartOf(?, $closingWords))
            ->getOrElse($closingWords);

        $ending = $hasJustAnswered ? '' : $closing;
        $isLastTextCut = $texts !== [] && str_starts_with($ending, array_last($texts));

        if ($isLastTextCut) {
            array_pop($texts);
        }

        $lost = $this->lostWordsOf($chat, [...$texts, $closing]);

        if ($hasJustAnswered) {
            $texts = array_diff($texts, [$closingWords]);
        }

        $filled = array_filter(
            [$lost, ...$texts, $ending],
            static fn (string $text): bool => Option::fromValue($text)->isDefined(),
        );

        return implode("\n\n", self::withoutRepeats(array_values($filled)));
    }

    /**
     * The texts without one that another holds as whole paragraphs, as an agent that closes its turn again repeats its
     * report with a line added; of two that are the same the last stays.
     *
     * @param  list<string>  $texts
     * @return list<string>
     */
    private static function withoutRepeats(array $texts): array
    {
        $kept = [];

        foreach ($texts as $index => $text) {
            $later = array_slice($texts, $index + 1);
            $longer = array_filter($texts, static fn (string $other): bool => strlen($other) > strlen($text));

            if (! array_any([...$later, ...$longer], self::holdsParagraphs(?, $text))) {
                $kept[] = $text;
            }
        }

        return $kept;
    }

    /**
     * Whether the text holds the other as whole paragraphs.
     */
    private static function holdsParagraphs(string $text, string $paragraphs): bool
    {
        return str_contains("\n\n{$text}\n\n", "\n\n".trim($paragraphs)."\n\n");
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
