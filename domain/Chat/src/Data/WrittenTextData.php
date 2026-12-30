<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Http\Data\TextBlockData;
use Closure;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What an agent wrote in its run that stands in no message yet: its reply texts, each with when it began, and what it
 * thinks when that is what it does now.
 */
final class WrittenTextData extends JournalData
{
    /**
     * Where one sentence stops and the next begins.
     */
    private const string SENTENCE_BREAK = '/(?<=[.!?:])\s+|\n+/';

    /**
     * How a whole sentence ends.
     */
    private const string SENTENCE_END = '/[.!?:]\s*$/';

    /**
     * @param  string  $runId
     * @param  string  $actorId  the agent that writes
     * @param  int  $position  the place of the last words in the run, from one
     * @param  string  $beganAt  when the text in hand began
     * @param  Option<string>  $thinking  what it thinks so far; none while it replies
     * @param  list<WrittenReplyData>  $replies  the one in hand last
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $actorId,
        public readonly int $position,
        public readonly string $beganAt,
        public readonly Option $thinking,
        #[DataCollectionOf(WrittenReplyData::class)]
        public readonly array $replies,
    ) {}

    /**
     * What is written in the run once the piece is added: to the text it belongs to, or as the start of the next one.
     *
     * @param  RunOrigin  $origin
     * @param  Option<self>  $written
     * @param  TurnTextPiece  $piece
     * @return self
     */
    public static function following(RunOrigin $origin, Option $written, TurnTextPiece $piece): self
    {
        $beganAt = ChronologicalPosition::textOfMoment($piece->startedAt);
        $position = $written->map(static fn (self $text): int => $text->position)->getOrElse(0) + 1;
        $before = $written->getOrElse(new self($origin->runId, $origin->actorId, 0, $beganAt, new None(), []));

        if ($piece->type->is(DriverTextType::Thinking)) {
            $thinking = new Some(implode([...$before->thinkingSince($beganAt), $piece->words]));

            return new self(
                $origin->runId,
                $origin->actorId,
                $position,
                $beganAt,
                $thinking,
                $before->replies,
            );
        }

        return new self(
            $origin->runId,
            $origin->actorId,
            $position,
            $beganAt,
            new None(),
            $before->repliesWith($beganAt, $piece->words),
        );
    }

    /**
     * What it thinks in the text that began at the moment; none when that is another text.
     *
     * @param  string  $beganAt
     * @return Option<string>
     */
    private function thinkingSince(string $beganAt): Option
    {
        return $this->thinking->filter(fn (): bool => $this->beganAt === $beganAt);
    }

    /**
     * The reply texts with the words added to the last one when it began at the moment, or as a new one after it.
     *
     * @param  string  $beganAt
     * @param  string  $words
     * @return list<WrittenReplyData>
     */
    private function repliesWith(string $beganAt, string $words): array
    {
        $last = Option::fromValue(array_last($this->replies))
            ->filter(static fn (WrittenReplyData $reply): bool => $reply->beganAt === $beganAt);

        foreach ($last as $reply) {
            return [...array_slice($this->replies, 0, -1), $reply->followedBy($words)];
        }

        return [
            ...$this->replies,
            WrittenReplyData::from([
                'beganAt' => $beganAt,
                'words' => $words,
            ]),
        ];
    }

    /**
     * The same without the texts that began before the moment, as they stand in a message; without any for none.
     *
     * @param  Option<string>  $openSince
     * @return self
     */
    public function since(Option $openSince): self
    {
        $replies = array_filter(
            $this->replies,
            static fn (WrittenReplyData $reply): bool => self::isOpenSince($reply->beganAt, $openSince),
        );

        return clone ($this, [
            'thinking' => $this->thinking->filter(fn (): bool => self::isOpenSince($this->beganAt, $openSince)),
            'replies' => array_values($replies),
        ]);
    }

    /**
     * The same with nothing written any more, one place further, so a page takes it over what it shows.
     */
    public function withdrawn(): self
    {
        return clone ($this->since(new None()), ['position' => $this->position + 1]);
    }

    /**
     * The same without a reply that only says the agent has nothing to add, as nobody has to read that.
     */
    public function withoutNothingNew(): self
    {
        $replies = array_filter(
            $this->replies,
            static fn (WrittenReplyData $reply): bool => ! TurnReply::saysNothingNew($reply->words),
        );

        return clone ($this, ['replies' => array_values($replies)]);
    }

    /**
     * Whether the agent wrote anything that stands in no message yet.
     */
    public function hasWords(): bool
    {
        return $this->replies !== [] || $this->thinking->isDefined();
    }

    /**
     * The same texts as the change gives them back, which gets all of them at once.
     *
     * @param  Closure(list<string>): array<int, string>  $change
     * @return self
     */
    public function mapTexts(Closure $change): self
    {
        $words = array_column($this->replies, 'words');
        $changed = $change([...$words, ...$this->thinking]);
        $replies = array_map(self::replyWith(...), $this->replies, array_slice($changed, 0, count($words)));

        return clone ($this, [
            'thinking' => Option::fromArraysValue($changed, count($words)),
            'replies' => $replies,
        ]);
    }

    /**
     * The reply with these words in place of its own.
     */
    private static function replyWith(WrittenReplyData $reply, string $words): WrittenReplyData
    {
        return WrittenReplyData::from([
            'beganAt' => $reply->beganAt,
            'words' => $words,
        ]);
    }

    /**
     * The same with only the reply text the last words belong to; none of them while it thinks.
     */
    public function inHand(): self
    {
        $isReplying = $this->thinking->isEmpty();

        return clone ($this, ['replies' => $this->lastReplies($isReplying)]);
    }

    /**
     * The last whole sentence of what the agent thinks, so the line changes a sentence at a time; none for a reply.
     *
     * @return Option<string>
     */
    public function thought(): Option
    {
        return $this->thinking->flatMap(self::lastSentenceOf(...));
    }

    /**
     * The last whole sentence of the words, or the words so far while there is none.
     *
     * @param  string  $words
     * @return Option<string>
     */
    private static function lastSentenceOf(string $words): Option
    {
        $plainWords = Str::remove('*', $words);
        $pieces = preg_split(self::SENTENCE_BREAK, $plainWords) ?: [];
        $sentences = array_filter($pieces);
        $whole = preg_grep(self::SENTENCE_END, $sentences) ?: $sentences;

        return Option::fromValue(array_last($whole))->map(trim(...));
    }

    /**
     * The drawn blocks of the reply text that began at the moment; empty when there is none.
     *
     * @param  string  $beganAt
     * @return list<TextBlockData>
     */
    public function blocksOf(string $beganAt): array
    {
        $reply = array_find($this->replies, static fn (WrittenReplyData $reply): bool => $reply->beganAt === $beganAt);

        return Option::fromValue($reply)
            ->map(static fn (WrittenReplyData $reply): array => $reply->blocks())
            ->getOrElse([]);
    }

    /**
     * The reply the last words belong to.
     *
     * @param  bool  $isReplying
     * @return list<WrittenReplyData>
     */
    private function lastReplies(bool $isReplying): array
    {
        if (! $isReplying) {
            return [];
        }

        return array_slice($this->replies, -1);
    }

    /**
     * Whether what began then is at or after the moment since when it is open.
     *
     * @param  string  $beganAt
     * @param  Option<string>  $openSince
     * @return bool
     */
    private static function isOpenSince(string $beganAt, Option $openSince): bool
    {
        return $openSince->filter(static fn (string $moment): bool => $beganAt >= $moment)->isDefined();
    }
}
