<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use Illuminate\Support\Str;

/**
 * A reply text an agent wrote in its turn so far, and when it began.
 */
final class WrittenReplyData extends JournalData
{
    /**
     * The commands an agent opens a text with, the reply command and the tag, also while one is still being written.
     */
    private const string COMMANDS = '/(?<![^\n])[ \t]*!\[(reply:[^\]]*(\]\s*|$)|\[(important\]{2}[ \t]*\n?|[a-z]*\]?$)|[a-z]*$)/i';

    /**
     * @param  string  $beganAt  the moment that places it among the entries of the chat, as its message will be
     * @param  string  $words
     */
    public function __construct(
        public readonly string $beganAt,
        public readonly string $words,
    ) {}

    /**
     * The same text with the words after those it has.
     */
    public function followedBy(string $words): self
    {
        return clone ($this, ['words' => $this->words.$words]);
    }

    /**
     * The text without its opening commands, drawn as its message will be.
     *
     * @return list<TextBlockData>
     */
    public function blocks(): array
    {
        $segments = preg_split(self::COMMANDS, $this->words) ?: [];

        return TextBlockData::paragraphsOf(implode($segments), Str::slug($this->beganAt), LineBreakStyle::Kept);
    }
}
