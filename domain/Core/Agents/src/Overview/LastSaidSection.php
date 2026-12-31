<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Dto\MessageWriter;
use Domain\Core\Agents\Messages\MessageWriterReader;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;
use Override;

/**
 * The newest messages others wrote to an agent in the chat it works in, with its replies, in its overview.
 */
final readonly class LastSaidSection implements OverviewSection
{
    /**
     * How many messages it shows at most.
     */
    private const int MESSAGE_LIMIT = 5;

    /**
     * How old a message it shows is at most, in hours.
     */
    private const int AGE_LIMIT_HOURS = 4;

    /**
     * How many replies to one message it shows at most.
     */
    private const int REPLY_LIMIT = 2;

    /**
     * How many characters of a message or a reply it shows at most.
     */
    private const int CHARACTER_LIMIT = 1_000;

    public function __construct(
        private CurrentInbox $inbox,
        private InboxesApi $inboxes,
        private MessageWriterReader $writers,
        private TakeoverTextWriter $takeover,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.last_said');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 100;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->inbox->id()
            ->filter(fn (string $inboxId): bool => $this->takeover->textFor($actor, $inboxId)->isEmpty())
            ->map($this->linesIn(?, $actor))
            ->getOrElse([]);
    }

    /**
     * The lines of the messages others wrote in the inbox that the actor read. Those it has not read stand in the
     * overview by themselves.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
     * @return list<string>
     */
    private function linesIn(string $inboxId, Actor $actor): array
    {
        $since = CarbonImmutable::now()->subHours(self::AGE_LIMIT_HOURS);
        $othersFilters = MessageFilters::inInbox($inboxId)->seenBy($actor)->writtenByOthersThan($actor)->since($since);
        $newest = $othersFilters->withoutNarration()->last(self::MESSAGE_LIMIT);
        $messages = $this->inboxes->findMessages($newest)->values();

        if ($messages->isEmpty()) {
            return [];
        }

        $messageIds = $messages->map(self::idOf(...))->values()->all();
        $answersFilters = MessageFilters::inInbox($inboxId)->answeringAny($messageIds)->writtenBy($actor);
        $replies = $this->inboxes->findMessages($answersFilters->withoutNarration())->groupBy(self::answeredIdOf(...));
        $writers = $this->writers->writersOf($messages->pluck('actorId')->unique()->values()->all());
        $lines = [];

        foreach ($messages as $message) {
            array_push($lines, ...self::messageLines($message, $writers[$message->actorId]));
            array_push($lines, ...self::replyLines($replies->get($message->id, new Collection())));
        }

        return $lines;
    }

    /**
     * The id of the message.
     */
    private static function idOf(MessageContract $message): string
    {
        return $message->id;
    }

    /**
     * The id of the message the reply answers.
     */
    private static function answeredIdOf(MessageContract $reply): string
    {
        return $reply->repliesToMessageId->get();
    }

    /**
     * The message under its number, time and writer; words from outside stand as a quote.
     *
     * @param  MessageContract  $message
     * @param  MessageWriter  $writer
     * @return list<string>
     */
    private static function messageLines(MessageContract $message, MessageWriter $writer): array
    {
        $head = __('agents.overview.last_said_message', [
            'number' => $message->number,
            'message' => $message->id,
            'time' => $message->createdAt->toIso8601String(),
            'writer' => $writer->label,
        ]);

        $words = $writer->wordsOf(self::shownOf($message->body));

        return [$head, self::indented($words, 2), ...self::cutLines($message->body, 2)];
    }

    /**
     * The newest replies to one message, the oldest of them first, or that there is none.
     *
     * @param  Collection<array-key, covariant MessageContract>  $replies
     * @return list<string>
     */
    private static function replyLines(Collection $replies): array
    {
        if ($replies->isEmpty()) {
            return [__('agents.overview.last_said_no_reply')];
        }

        $lines = [];

        if ($replies->count() > self::REPLY_LIMIT) {
            $lines[] = __('agents.overview.last_said_replies', [
                'count' => $replies->count(),
                'shown' => self::REPLY_LIMIT,
            ]);
        }

        foreach ($replies->take(-self::REPLY_LIMIT) as $reply) {
            $lines[] = __('agents.overview.last_said_reply', [
                'time' => $reply->createdAt->toIso8601String(),
                'message' => $reply->id,
            ]);

            $lines[] = self::indented(self::shownOf($reply->body), 4);

            array_push($lines, ...self::cutLines($reply->body, 4));
        }

        return $lines;
    }

    /**
     * As much of the words as the overview shows.
     */
    private static function shownOf(string $body): string
    {
        return mb_substr($body, 0, self::CHARACTER_LIMIT);
    }

    /**
     * The line that says the words were cut off; none for words that are shown whole.
     *
     * @param  string  $body
     * @param  int  $depth
     * @return list<string>
     */
    private static function cutLines(string $body, int $depth): array
    {
        if (mb_strlen($body) <= self::CHARACTER_LIMIT) {
            return [];
        }

        $note = __('agents.overview.last_said_cut', ['count' => number_format(self::CHARACTER_LIMIT)]);

        return [self::indented($note, $depth)];
    }

    /**
     * The text with each of its lines this far in, so none reads as a line of the list.
     */
    private static function indented(string $text, int $depth): string
    {
        $margin = str_repeat(' ', $depth);

        return $margin.str_replace("\n", "\n{$margin}", $text);
    }
}
