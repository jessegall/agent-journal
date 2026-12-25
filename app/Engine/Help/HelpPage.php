<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * One page of the help, as its Markdown file writes it: its first heading is its title, and the paragraph below that the
 * line that sums it up.
 */
final readonly class HelpPage
{
    /**
     * What stands between the subject and the name of a page in its id.
     */
    public const string SEPARATOR = '/';

    /**
     * The position of a page that names none: after those that do.
     */
    public const int LAST_POSITION = 100_000;

    private const string TITLE = '/\A# (.+)\n*/';

    /**
     * What a piece of Markdown opens with that is no paragraph, such as a list or a table.
     */
    private const string NO_PARAGRAPH = '/\A(#|>|\||`{3}|<|[-*] |\d+\. )/';

    private const string CODE_EDGE = '```';

    private const string HEADING = '## ';

    /**
     * @param  string  $subject  the key of the subject it is about
     * @param  string  $name  what it is called in an address
     * @param  string  $title
     * @param  string  $line  what sums it up; blank for a page without such a line
     * @param  string  $text  the whole Markdown text, its title too
     * @param  int  $position  where it stands in the contents, the lowest first
     */
    private function __construct(
        public string $subject,
        public string $name,
        public string $title,
        public string $line,
        public string $text,
        public int $position,
    ) {}

    /**
     * The page of the text; without a heading above it, its name is its title.
     */
    public static function of(string $subject, string $name, string $text, int $position = self::LAST_POSITION): self
    {
        $title = self::titleIn($text)->getOrElse(Str::headline($name));

        return new self($subject, $name, $title, self::lineIn($text), $text, $position);
    }

    /**
     * What names the page among all of them: its subject and its name.
     */
    public function id(): string
    {
        return $this->subject.self::SEPARATOR.$this->name;
    }

    /**
     * The parts of the page in order: what stands above its first heading, then each heading with its text.
     *
     * @return non-empty-list<HelpSection>
     */
    public function sections(): array
    {
        $sections = [];
        $heading = new None();
        $lines = [];
        $isInCode = false;

        foreach (explode("\n", self::bodyOf($this->text)) as $line) {
            $isInCode = $isInCode !== self::isCodeEdge($line);

            if ($isInCode || ! str_starts_with($line, self::HEADING)) {
                $lines[] = $line;

                continue;
            }

            $sections[] = new HelpSection(count($sections), implode("\n", $lines), $heading);
            $heading = new Some(self::headingOf($line));
            $lines = [];
        }

        return [...$sections, new HelpSection(count($sections), implode("\n", $lines), $heading)];
    }

    /**
     * The words of the heading the text opens with; none for a text that opens with something else.
     *
     * @param  string  $text
     * @return Option<string>
     */
    private static function titleIn(string $text): Option
    {
        preg_match(self::TITLE, $text, $found);

        return Option::fromValue(trim($found[1] ?? ''));
    }

    /**
     * What sums the text up: the paragraph it opens with; blank for one that opens with something else.
     */
    private static function lineIn(string $text): string
    {
        $opening = trim(Str::before(ltrim(self::bodyOf($text)), "\n\n"));

        if (preg_match(self::NO_PARAGRAPH, $opening) === 1) {
            return '';
        }

        return Str::squish($opening);
    }

    /**
     * The text without its title.
     */
    private static function bodyOf(string $text): string
    {
        return (string) preg_replace(self::TITLE, '', $text);
    }

    /**
     * Whether a code example starts or ends on the line.
     */
    private static function isCodeEdge(string $line): bool
    {
        return str_starts_with(ltrim($line), self::CODE_EDGE);
    }

    /**
     * The words of the line that is a heading.
     */
    private static function headingOf(string $line): string
    {
        return trim(substr($line, strlen(self::HEADING)));
    }
}
