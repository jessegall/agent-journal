<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use Closure;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent wrote in its turn so far: the text in hand, and the reply texts before it.
 */
final class WrittenTextData extends JournalData
{
    /**
     * The command an agent opens a reply with, also while it is still being written.
     */
    private const string REPLY_COMMAND = '/(?<![^\n])!\[(reply:[^\]]*(\]\s*|$)|[a-z]*$)/';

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
     * @param  DriverTextType  $type
     * @param  int  $position  the place of the last words in the turn, from one
     * @param  string  $words
     * @param  list<string>  $previousReplies
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly DriverTextType $type,
        public readonly int $position,
        public readonly string $words,
        public readonly array $previousReplies,
    ) {}

    /**
     * What is written in the run once the piece is added: to the text in hand, or as the start of the next one.
     *
     * @param  string  $runId
     * @param  Option<self>  $written
     * @param  TurnTextPiece  $piece
     * @return self
     */
    public static function following(string $runId, Option $written, TurnTextPiece $piece): self
    {
        $position = $written->map(static fn (self $text): int => $text->position)->getOrElse(0);

        $before = $written->filterNot(static fn (): bool => $piece->isFirst())->map(
            static fn (self $text): string => $text->words,
        );

        $previous = $written
            ->map(static fn (self $text): array => $text->repliesBefore($piece))
            ->getOrElse([]);

        return new self($runId, $piece->type, $position + 1, implode([...$before, $piece->words]), $previous);
    }

    /**
     * The reply texts that were whole before the piece: all of them when it starts a new one.
     *
     * @param  TurnTextPiece  $piece
     * @return list<string>
     */
    private function repliesBefore(TurnTextPiece $piece): array
    {
        if ($piece->isFirst()) {
            return $this->replies();
        }

        return $this->previousReplies;
    }

    /**
     * The same texts as the change gives them back, which gets all of them at once.
     *
     * @param  Closure(list<string>): array<int, string>  $change
     * @return self
     */
    public function mapTexts(Closure $change): self
    {
        $changed = $change([$this->words, ...$this->previousReplies]);

        return clone ($this, [
            'words' => $changed[0],
            'previousReplies' => array_slice($changed, 1),
        ]);
    }

    /**
     * The last whole sentence of what the agent thinks, so the line changes a sentence at a time; none for a reply.
     *
     * @return Option<string>
     */
    public function thought(): Option
    {
        if ($this->type->isNot(DriverTextType::Thinking)) {
            return new None();
        }

        $plainWords = Str::remove('*', $this->words);
        $pieces = preg_split(self::SENTENCE_BREAK, $plainWords) ?: [];
        $sentences = array_filter($pieces);
        $whole = preg_grep(self::SENTENCE_END, $sentences) ?: $sentences;

        return Option::fromValue(array_last($whole))->map(trim(...));
    }

    /**
     * The reply of the turn without its opening commands, drawn as its message will be.
     *
     * @return list<TextBlockData>
     */
    public function blocks(): array
    {
        $texts = array_map(self::withoutCommand(...), $this->replies());

        return TextBlockData::paragraphsOf(implode("\n\n", $texts), 'text', LineBreakStyle::Kept);
    }

    /**
     * Every reply text of the turn, the one in hand last.
     *
     * @return list<string>
     */
    private function replies(): array
    {
        $isReply = $this->type->is(DriverTextType::Reply);

        if ($isReply) {
            return [...$this->previousReplies, $this->words];
        }

        return $this->previousReplies;
    }

    /**
     * The reply text without the command it opens with.
     */
    private static function withoutCommand(string $reply): string
    {
        $segments = preg_split(self::REPLY_COMMAND, $reply) ?: [];

        return implode($segments);
    }
}
