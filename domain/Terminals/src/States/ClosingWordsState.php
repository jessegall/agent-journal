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
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\RunDeliveries;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\AssignmentReader;
use Domain\Core\Agents\Contracts\AssignmentWait;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\AnsweredMessageReader;
use Domain\Core\Inboxes\Contracts\ImportantTag;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\RepeatedWords;
use Generator;
use Illuminate\Support\Str;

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
     * The closing words of this turn that only repeated what stands in the chat, for which the agent was asked to write
     * the news alone; none while it was not asked.
     *
     * @var Option<string>
     */
    public Option $repeatedWords;

    public function __construct(
        private readonly CurrentRun $run,
        private readonly RunTextLog $texts,
        private readonly ActorResolver $actors,
        private readonly InboxesApi $inboxes,
        private readonly TurnQuestionReader $questions,
        private readonly DriverRunStore $runs,
        private readonly AnsweredMessageReader $answered,
        private readonly RunDeliveries $deliveries,
        private readonly OutsiderReader $outsiders,
        private readonly UserChats $userChats,
        private readonly TaggedReply $replies,
        private readonly ImportantTag $important,
        private readonly AssignmentReader $assignments,
        private readonly AssignmentWait $waits,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Starts a new turn, which may close with the same words.
     *
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): array
    {
        $this->writtenWords = new None();
        $this->repeatedWords = new None();

        return [];
    }

    /**
     * Writes the texts of the agent's turn, the closing words last, in the chat as the agent's message, once: the reply
     * of its turn when the agent may stop. Words that only close an answer sent with a tool stay in the terminal, and
     * those that repeat what stands in the chat are sent back once.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, OnDelivery|StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $origin = $this->run->origin();
        $words = $this->questions->closingWordsOf($call, $origin)->getOrElse('');

        $isEmpty = Option::fromValue($words)->isEmpty();
        $isRepeated = $this->writtenWords->select($words)->isDefined();
        $hasNothingToWrite = $isEmpty || $isRepeated || $this->isSilentAfterRepeat($call);

        if ($hasNothingToWrite) {
            return;
        }

        foreach (TerminalChat::query()->forAgent($this->actorId)->option() as $chat) {
            $questions = $origin->flatMap($this->questions->questionFor(?, $chat->inbox_id));

            $isWaiting = $questions->isEmpty()
                && $this->waits->keepsWordsBack($chat->inbox_id, $this->actorId);

            if ($isWaiting && $this->replies->textOf($words)->replies === []) {
                $this->writtenWords = new Some($words);

                $this->closeTurn();

                return;
            }

            $subject = InboxSubject::of($chat->inbox_id);

            // Closing words called important are for the user also after an answer sent with a tool.
            $hasJustAnswered = ! $this->important->isIn($words)
                && $this->questions->onlyCloseReply($words, $subject, $origin);

            if (! $hasJustAnswered && $this->isFirstRepeat($chat, $words)) {
                $text = __('terminals.prompts.closing_repeats', ['words' => TurnReply::NOTHING_NEW]);
                $refusal = StateResponse::deny($text);

                yield $refusal;
                yield new OnDelivery(fn (): array => $this->noteRepeated($words), new Some($refusal));

                return;
            }

            $inboxId = $questions->map(self::inboxOf(...))->getOrElse($chat->inbox_id);
            $closing = $this->closingWords($chat, $words);
            $texts = $this->textsIn($inboxId, $chat, $closing, $hasJustAnswered);

            if ($texts === []) {
                $this->writtenWords = new Some($words);

                $this->closeTurn();

                return;
            }

            foreach ($questions as $question) {
                $answer = $this->answerTo($question, implode("\n\n", $texts));

                yield new OnDelivery(fn (): array => $this->write($words, $answer));

                return;
            }

            $writtenAt = $this->beganAtOf(array_last($texts))->orElse($call->writtenAt());
            $reply = $this->writeOf($chat->inbox_id, $texts, isTurnReply: true, writtenAt: $writtenAt);
            $message = $this->writeOf($chat->inbox_id, $texts, isTurnReply: false, writtenAt: $writtenAt);

            yield new OnDelivery(
                fn (): array => $this->write($words, $reply),
                otherwise: new Some(fn (): array => $this->write($words, $message)),
            );
        }
    }

    // ----------[ Internals ]----------

    /**
     * Notes the words the agent was sent back with, as they only repeat what stands in the chat.
     *
     * @param  string  $words
     * @return list<never>
     */
    private function noteRepeated(string $words): array
    {
        $this->repeatedWords = new Some(trim($words));

        return [];
    }

    /**
     * Notes the closing words as written, and runs the commands that write them in the transaction of the hook.
     *
     * @param  string  $words
     * @param  Generator<int, CreateTerminalMessageCommand>  $commands
     * @return list<AtomicCommandBatch>
     */
    private function write(string $words, Generator $commands): array
    {
        $this->writtenWords = new Some($words);

        return [new AtomicCommandBatch($commands)];
    }

    /**
     * What the words add to those of a refused stop of this turn, which stand in the chat; all of them when they do not
     * open with those.
     */
    private function newPartOf(string $words): string
    {
        return $this->writtenWords
            ->filter(static fn (string $written): bool => str_starts_with($words, "{$written}\n\n"))
            ->map(static fn (string $written): string => trim(Str::after($words, $written)))
            ->getOrElse($words);
    }

    /**
     * Whether the words only repeat what the agent wrote in the chat since somebody else last did, and it was not asked
     * for the news in this turn yet. Words called important repeat only what was called important too.
     */
    private function isFirstRepeat(TerminalChat $chat, string $words): bool
    {
        $earlier = $this->ownMessagesIn($chat);

        if ($this->important->isIn($words)) {
            $earlier = array_filter($earlier, static fn (MessageContract $message): bool => $message->isImportant);
        }

        $said = $this->important->without($words);

        return $this->repeatedWords->isEmpty() && RepeatedWords::areIn($said, self::bodiesOf($earlier));
    }

    /**
     * What the agent wrote in the chat since somebody else last did, the oldest first.
     *
     * @param  TerminalChat  $chat
     * @return list<MessageContract>
     */
    private function ownMessagesIn(TerminalChat $chat): array
    {
        $own = [];

        foreach ($this->lastMessagesIn($chat) as $message) {
            $own = $message->actorId === $this->actorId ? [...$own, $message] : [];
        }

        return $own;
    }

    /**
     * The words of each message.
     *
     * @param  array<MessageContract>  $messages
     * @return list<string>
     */
    private static function bodiesOf(array $messages): array
    {
        return array_values(array_map(static fn (MessageContract $message): string => $message->body, $messages));
    }

    /**
     * The newest messages of the chat, the oldest of them first.
     *
     * @param  TerminalChat  $chat
     * @return list<MessageContract>
     */
    private function lastMessagesIn(TerminalChat $chat): array
    {
        $filters = MessageFilters::inInbox($chat->inbox_id)->withReactions()->last(self::SEARCHED_MESSAGES_LIMIT);

        return $this->inboxes->findMessages($filters)->values()->all();
    }

    /**
     * Whether the words only say that the agent has nothing to add to what it wrote in the chat, or to its reaction there.
     */
    private function isNothingNew(TerminalChat $chat, string $words): bool
    {
        return TurnReply::saysNothingNew($words) && ($this->ownMessagesIn($chat) !== [] || $this->hasReactedIn($chat));
    }

    /**
     * Whether the agent put a reaction on the newest message of the chat, also one that says it only saw it.
     */
    private function hasReactedIn(TerminalChat $chat): bool
    {
        return Option::fromValue(array_last($this->lastMessagesIn($chat)))
            ->filter(fn (MessageContract $message): bool => $message->hasReactionOf($this->actorId))
            ->isDefined();
    }

    /**
     * Whether the stop comes without words after the agent was asked for only the news, so there is none.
     */
    private function isSilentAfterRepeat(HookCall $call): bool
    {
        return $this->repeatedWords->isDefined() && Option::fromValue(trim((string) $call->closingWords()))->isEmpty();
    }

    /**
     * The texts nobody saw yet, without what the agent was asked to shorten and without words that say nothing is new.
     *
     * @param  TerminalChat  $chat
     * @param  list<string>  $texts
     * @return list<string>
     */
    private function withoutRepeated(TerminalChat $chat, array $texts): array
    {
        $kept = array_filter(
            $texts,
            fn (string $text): bool => ! $this->isRepeated($text) && ! $this->isNothingNew($chat, $text),
        );

        return array_values($kept);
    }

    /**
     * Whether these are the words that were sent back, as they only repeated what stands in the chat.
     */
    private function isRepeated(string $words): bool
    {
        return $this->repeatedWords->select(trim($words))->isDefined();
    }

    /**
     * The words of the stop the journal refused just before; none when it refused none.
     *
     * @return Option<string>
     */
    private function refusedWords(): Option
    {
        return $this->run->origin()
            ->flatMap($this->runs->wordsOfRefusedStop(...))
            ->map(trim(...))
            ->flatMap(Option::fromValue(...));
    }

    /**
     * Whether these are the words of a refused stop that only closed an answer the agent sent with a tool.
     */
    private function isClosingReply(string $words): bool
    {
        return $this->run->origin()->filter($this->deliveries->isClosingReply(?, $words))->isDefined();
    }

    /**
     * The words of a refused stop that stand in no message yet, as the answer to a question waits until the stop goes
     * through; none when they are among the texts or the words the agent closes with now, only closed an answer, or were
     * sent back as a repeat.
     *
     * @param  TerminalChat  $chat
     * @param  list<string>  $texts
     * @return Option<string>
     */
    private function lostWordsOf(TerminalChat $chat, array $texts): Option
    {
        $refused = $this->refusedWords()
            ->filterNot($this->isClosingReply(...))
            ->filterNot($this->isRepeated(...));

        if ($refused->isEmpty()) {
            return $refused;
        }

        $own = array_filter(
            $this->lastMessagesIn($chat),
            fn (MessageContract $message): bool => $message->actorId === $this->actorId,
        );

        // A message holds its words without the tag, so they are compared without it.
        $known = array_map($this->important->without(...), [...array_column($own, 'body'), ...$texts]);

        return $refused->filterNot(fn (string $words): bool => $this->isAmong($words, $known));
    }

    /**
     * Whether the words stand in the texts, whole in one or cut over several.
     *
     * @param  string  $words
     * @param  list<string>  $texts
     * @return bool
     */
    private function isAmong(string $words, array $texts): bool
    {
        $said = $this->important->without($words);

        return array_any($texts, str_contains(?, $said)) || self::isMadeOf($said, $texts);
    }

    /**
     * Whether nothing of the words is left without the texts, as a text that was cut stands in several messages.
     *
     * @param  string  $words
     * @param  list<string>  $texts
     * @return bool
     */
    private static function isMadeOf(string $words, array $texts): bool
    {
        $rest = Str::remove(array_map(trim(...), $texts), $words);

        return Option::fromValue(trim($rest))->isEmpty();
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
                isTurnReply: true,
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
     * reads along, or where another agent gave the work and no user does; nothing when the agent just answered there, or
     * handed in its work and adds nothing.
     *
     * @param  string  $inboxId
     * @param  TerminalChat  $chat
     * @param  Option<string>  $closingWords
     * @param  bool  $hasJustAnswered
     * @return list<string>
     */
    private function textsIn(string $inboxId, TerminalChat $chat, Option $closingWords, bool $hasJustAnswered): array
    {
        if (! $this->outsiders->isIn($inboxId)) {
            // What an agent says on its way to a report is of its own work, not a second answer to who gave it.
            if ($closingWords->isEmpty() && $this->hasHandedInWork($inboxId)) {
                return [];
            }

            return $this->textsOf($chat, $closingWords, $hasJustAnswered, $this->isReportOnly($inboxId));
        }

        if ($hasJustAnswered) {
            return [];
        }

        return [...$closingWords];
    }

    /**
     * Whether another agent gave the work of the inbox and no user reads along, so what the agent wrote on the way is
     * for nobody there.
     */
    private function isReportOnly(string $inboxId): bool
    {
        return $this->assignments->standingWorkOf($inboxId, $this->actorId)->isDefined()
            && $this->userChats->userIn($inboxId)->isEmpty();
    }

    /**
     * Whether the text holds a reply command, which sends it where it says.
     */
    private function isTagged(string $text): bool
    {
        return $this->replies->textOf($text)->replies !== [];
    }

    /**
     * Whether the agent answered the work it was given in the inbox, such as with a report, and no user reads along there.
     */
    private function hasHandedInWork(string $inboxId): bool
    {
        if ($this->userChats->userIn($inboxId)->isDefined()) {
            return false;
        }

        $filters = MessageFilters::inInbox($inboxId)->writtenBy($this->actors->actorOf($this->actorId));

        return $this->answered->answeredBy($inboxId, $this->actorId)
            ->map($filters->answering(...))
            ->filter($this->inboxes->messageExists(...))
            ->isDefined();
    }

    /**
     * Every text of the turn in its order, the closing words last. What stands in a message already, as someone else wrote
     * in the chat meanwhile, is left out, and so is a text another holds.
     *
     * @param  TerminalChat  $chat
     * @param  Option<string>  $closingWords
     * @param  bool  $hasJustAnswered
     * @param  bool  $isReportOnly  whether of the texts before the closing words only those with a reply command go out
     * @return list<string>
     */
    private function textsOf(
        TerminalChat $chat,
        Option $closingWords,
        bool $hasJustAnswered,
        bool $isReportOnly,
    ): array {
        $shown = $this->run->origin()->map($this->texts->textsOf(...))->getOrElse([]);
        $texts = $this->withoutRepeated($chat, $shown);
        $texts = $isReportOnly ? array_values(array_filter($texts, $this->isTagged(...))) : $texts;

        $closing = $closingWords->map($this->unwrittenPartOf(...));
        $ending = $hasJustAnswered ? [] : [...$closing];
        $isLastTextCut = $texts !== [] && array_any($ending, static fn (string $text): bool => str_starts_with($text, array_last($texts)));

        if ($isLastTextCut) {
            array_pop($texts);
        }

        $lost = $this->lostWordsOf($chat, [...$shown, ...$closing]);

        if ($hasJustAnswered) {
            $texts = array_diff($texts, [...$closingWords]);
        }

        $filled = array_filter(
            [...$lost, ...$texts, ...$ending],
            fn (string $text): bool => Option::fromValue($text)->isDefined() && ! $this->important->isAlone($text),
        );

        return self::withoutRepeats(array_values($filled));
    }

    /**
     * The part of the words that the run has not written yet.
     */
    private function unwrittenPartOf(string $words): string
    {
        return $this->run->origin()->map($this->texts->unwrittenPartOf(?, $words))->getOrElse($words);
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
     * The message of the work the words answer: never one written after them, which the turn was not given.
     *
     * @param  string  $inboxId
     * @param  Option<CarbonInterface>  $writtenAt
     * @return Option<string>
     */
    private function workAnsweredIn(string $inboxId, Option $writtenAt = new None()): Option
    {
        $received = $this->answered->answeredBy($inboxId, $this->actorId);

        foreach ($writtenAt as $time) {
            return $received->flatMap(
                fn (string $id): Option => $this->assignments->answeredAt($inboxId, $this->actorId, $id, $time),
            );
        }

        return $received;
    }

    /**
     * The commands that write the texts in the inbox as the agent: the last is the reply, and each before it stands
     * where the agent wrote it. Those of a child agent are together its answer to what it received last of its parent,
     * unless it goes on.
     *
     * @param  string  $inboxId
     * @param  non-empty-list<string>  $texts
     * @param  bool  $isTurnReply
     * @param  Option<CarbonInterface>  $writtenAt  when the agent began the last of them; none when unknown
     * @return Generator<int, CreateTerminalMessageCommand>
     */
    private function writeOf(
        string $inboxId,
        array $texts,
        bool $isTurnReply,
        Option $writtenAt = new None(),
    ): Generator {
        $workId = $this->workAnsweredIn($inboxId, $writtenAt);
        $repliesToMessageId = $workId->filter(static fn (): bool => $isTurnReply);
        $lines = $this->linesIn($texts, $workId);
        $reply = implode("\n\n", array_slice($texts, count($lines)));

        foreach ($lines as $line) {
            yield from $this->writeLine($inboxId, $line);
        }

        foreach (self::partsOf($reply) as $part) {
            yield new CreateTerminalMessageCommand(
                $this->actorId,
                $inboxId,
                CreateMessageData::new($part),
                [],
                $isTurnReply,
                $repliesToMessageId,
                new Some(MessageCopy::placedAt($writtenAt)),
            );
        }

        $this->closeTurn();
    }

    /**
     * What the agent wrote on the way to its reply; none in an answer to its parent, which is one message, and none where
     * a text holds a reply command, which the reply reads.
     *
     * @param  non-empty-list<string>  $texts
     * @param  Option<string>  $workId  the message of its parent it answers
     * @return list<string>
     */
    private function linesIn(array $texts, Option $workId = new None()): array
    {
        $hasCommand = array_any($texts, fn (string $text): bool => $this->replies->textOf($text)->replies !== []);

        if ($workId->isDefined() || $hasCommand) {
            return [];
        }

        return array_slice($texts, 0, -1);
    }

    /**
     * The commands that write what the agent wrote on the way, at the time it did.
     *
     * @param  string  $inboxId
     * @param  string  $line
     * @return Generator<int, CreateTerminalMessageCommand>
     */
    private function writeLine(string $inboxId, string $line): Generator
    {
        $writtenAt = $this->beganAtOf($line);
        $copy = new Some(MessageCopy::placedAt($writtenAt));

        foreach (self::partsOf($line) as $part) {
            yield new CreateTerminalMessageCommand(
                $this->actorId,
                $inboxId,
                CreateMessageData::new($part),
                [],
                copy: $copy,
            );
        }
    }

    /**
     * When the agent began the text, which is where it stands in the chat; none when nothing says so.
     *
     * @param  string  $text
     * @return Option<CarbonImmutable>
     */
    private function beganAtOf(string $text): Option
    {
        return $this->run->origin()->flatMap($this->texts->writtenAtOf(?, $text));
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
        foreach ($this->run->origin() as $origin) {
            $this->texts->close($origin, $this->writtenWords->getOrElse(''));
        }
    }

    /**
     * The words that are new since the last ones.
     *
     * @param  TerminalChat  $chat
     * @param  string  $words
     * @return Option<string>
     */
    private function closingWords(TerminalChat $chat, string $words): Option
    {
        if ($this->isNothingNew($chat, $words)) {
            return new None();
        }

        return Option::fromValue($this->newPartOf($words));
    }
}
