<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;
use Symfony\Component\Finder\SplFileInfo;

/**
 * One piece of instructions: its key, the part it stands in, and its text.
 */
final class Instruction extends JournalDto
{
    /**
     * The extension of a file that holds a piece.
     */
    public const string EXTENSION = 'md';

    /**
     * What a title of Markdown begins with.
     */
    public const string TITLE = '# ';

    /**
     * @param  string  $key
     * @param  InstructionSection  $section
     * @param  string  $text
     * @param  Option<string>  $authorId  who wrote the text last; none for a text the journal or a file brings
     * @param  float  $position  its place among the pieces of its part; pieces of one place stand by their key
     */
    public function __construct(
        public readonly string $key,
        public readonly InstructionSection $section,
        public readonly string $text,
        public readonly Option $authorId,
        public readonly float $position = 0,
    ) {}

    /**
     * A piece in the user part, which a user or an agent wrote.
     *
     * @param  string  $key
     * @param  string  $text
     * @param  Option<string>  $authorId
     * @param  float  $position
     * @return self
     */
    public static function ofUser(string $key, string $text, Option $authorId, float $position = 0): self
    {
        return new self($key, InstructionSection::User, $text, $authorId, $position);
    }

    /**
     * What the piece is called on a screen: a file by its path, and any other by the title its text begins
     * with. A text without a title goes by its key.
     */
    public function label(): string
    {
        if ($this->isFile()) {
            return $this->key;
        }

        $text = ltrim($this->text);
        $firstLine = Str::before($text, "\n");

        if (! str_starts_with($firstLine, self::TITLE)) {
            return $this->key;
        }

        $title = Str::after($firstLine, self::TITLE);

        return trim($title);
    }

    /**
     * Whether the piece is a file the agent's driver reads itself, which stays as it is and in the order it came.
     */
    public function isFile(): bool
    {
        return $this->section->is(InstructionSection::File);
    }

    /**
     * Whether the journal or a domain ships the piece.
     */
    public function isShipped(): bool
    {
        return $this->section->value <= InstructionSection::Domain->value;
    }

    /**
     * The text without the title it begins with; the whole text when it begins with none.
     */
    public function textUnderTitle(): string
    {
        $text = ltrim($this->text);

        if (! str_starts_with($text, self::TITLE)) {
            return $text;
        }

        $under = Str::after($text, "\n");

        return ltrim($under);
    }

    /**
     * The first sentence under the title, which says what the piece is for, without its marks of Markdown.
     */
    public function firstSentence(): string
    {
        $lines = explode("\n", $this->textUnderTitle());
        $words = array_filter($lines, static fn (string $line): bool => ! Str::startsWith($line, ['#', '- {{']));
        $opening = Str::before(ltrim(implode("\n", $words)), "\n\n");
        $item = Str::before(Str::chopStart($opening, '- '), "\n- ");
        $withoutCode = MatchRemover::remove('/`|\*\*/', $item);
        $plain = str_replace("\n", ' ', $withoutCode);
        $sentence = Str::before($plain, '. ');

        return rtrim($sentence, '.');
    }

    /**
     * How long the pieces are together.
     *
     * @param  list<self>  $pieces
     * @return int
     */
    public static function bytesOf(array $pieces): int
    {
        $texts = array_map(static fn (self $piece): string => $piece->text, $pieces);
        $whole = implode($texts);

        return strlen($whole);
    }

    /**
     * The same piece with another text, such as with its placeholders filled.
     */
    public function withText(string $text): self
    {
        return clone ($this, ['text' => $text]);
    }

    /**
     * The piece a Markdown file holds, keyed by its path in its folder without the extension.
     */
    public static function ofFile(SplFileInfo $file, InstructionSection $section): self
    {
        $path = $file->getRelativePathname();
        $key = substr($path, 0, -strlen('.'.self::EXTENSION));
        $text = trim($file->getContents());

        return new self($key, $section, $text, None::create());
    }
}
