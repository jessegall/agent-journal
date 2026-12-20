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
use Illuminate\Support\Str;

/**
 * A text of an agent's turn as far as it is written.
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
     * @param  DriverTextType  $type
     * @param  int  $number  the number of the text within its turn
     * @param  int  $position  the place of the last words in the text, from one
     * @param  string  $words
     */
    public function __construct(
        public readonly DriverTextType $type,
        public readonly int $number,
        public readonly int $position,
        public readonly string $words,
    ) {}

    /**
     * The text with the words of the piece at its end; only those for the first piece of a text.
     *
     * @param  Option<self>  $written
     * @param  TurnTextPiece  $piece
     * @return self
     */
    public static function following(Option $written, TurnTextPiece $piece): self
    {
        $before = $written
            ->filterNot(static fn (): bool => $piece->isFirst())
            ->map(static fn (self $text): string => $text->words);

        return new self($piece->type, $piece->number, $piece->position, implode([...$before, $piece->words]));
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
     * The reply without its opening command, drawn as its message will be; nothing for a thought.
     *
     * @return list<TextBlockData>
     */
    public function blocks(): array
    {
        if ($this->type->isNot(DriverTextType::Reply)) {
            return [];
        }

        $pieces = preg_split(self::REPLY_COMMAND, $this->words) ?: [];

        return TextBlockData::paragraphsOf(implode($pieces), "text-{$this->number}", LineBreakStyle::Kept);
    }
}
