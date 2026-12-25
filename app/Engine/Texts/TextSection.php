<?php

declare(strict_types=1);

namespace App\Engine\Texts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;

/**
 * A part of a text: what stands above its first heading, or one heading with the text below it.
 */
final readonly class TextSection
{
    /**
     * The mark that makes a quote a note, as a pattern: one of the five GitHub knows.
     */
    public const string NOTE_MARK = '\[!(?:NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]';

    /**
     * What a reader does not read as words: the code examples, the mark of a note and the tags of a part that folds.
     */
    private const string UNREAD = '%^(```|~~~).*?^\1\h*$|'.self::NOTE_MARK.'|</?(?:details|summary)>%ms';

    private const string CODE_EDGE = '```';

    private const string HEADING = '## ';

    /**
     * A link with its words apart from its address.
     */
    private const string LINK = '/\[([^\]]*)\]\([^)\s]*\)/';

    /**
     * @param  int  $number  which heading of the text it is, 0 for the text above the first
     * @param  string  $text
     * @param  Option<string>  $heading  none for the text above the first heading
     */
    public function __construct(public int $number, public string $text, public Option $heading = new None()) {}

    /**
     * The parts of the Markdown text in order: what stands above its first heading, then each heading with its text.
     *
     * @param  string  $text
     * @return non-empty-list<self>
     */
    public static function allIn(string $text): array
    {
        $sections = [];
        $heading = new None();
        $lines = [];
        $isInCode = false;

        foreach (explode("\n", $text) as $line) {
            $isInCode = $isInCode !== self::isCodeEdge($line);

            if ($isInCode || ! str_starts_with($line, self::HEADING)) {
                $lines[] = $line;

                continue;
            }

            $sections[] = new self(count($sections), implode("\n", $lines), $heading);

            $heading = new Some(self::headingOf($line));
            $lines = [];
        }

        return [...$sections, new self(count($sections), implode("\n", $lines), $heading)];
    }

    /**
     * The words of its heading and its text, as somebody searches them.
     */
    public function words(): string
    {
        return implode("\n", [...$this->heading, $this->prose()]);
    }

    /**
     * Its text as Markdown with only what is read as words.
     */
    public function prose(): string
    {
        return (string) preg_replace(self::LINK, '$1', MatchRemover::remove(self::UNREAD, $this->text));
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
