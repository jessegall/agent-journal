<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\None;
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
     * The place of a page that names none: after those that do.
     */
    public const int LAST_PLACE = 100_000;

    private const string TITLE = '/\A# (.+)\n*/';

    /**
     * What a piece of Markdown opens with that is no paragraph, such as a list or a table.
     */
    private const string NO_PARAGRAPH = '/\A(#|>|\||`{3}|<|[-*] |\d+\. )/';

    private const string FENCE = '```';

    private const string HEADING = '## ';

    /**
     * @param  string  $subject  the key of the subject it is about
     * @param  string  $name  what it is called in an address
     * @param  string  $title
     * @param  string  $line  what sums it up; blank for a page without such a line
     * @param  string  $text  the whole Markdown text, its title too
     * @param  int  $place  where it stands in the contents, the lowest first
     */
    private function __construct(
        public string $subject,
        public string $name,
        public string $title,
        public string $line,
        public string $text,
        public int $place,
    ) {}

    /**
     * The page of the text; without a heading above it, its name is its title.
     */
    public static function of(string $subject, string $name, string $text, int $place = self::LAST_PLACE): self
    {
        $hasTitle = preg_match(self::TITLE, $text, $found) === 1;
        $title = $hasTitle ? trim($found[1]) : Str::headline($name);
        $body = $hasTitle ? substr($text, strlen($found[0])) : $text;
        $opening = trim(Str::before(ltrim($body), "\n\n"));
        $line = preg_match(self::NO_PARAGRAPH, $opening) === 1 ? '' : Str::squish($opening);

        return new self($subject, $name, $title, $line, $text, $place);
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
        $body = preg_replace(self::TITLE, '', $this->text) ?? '';
        $sections = [];
        $heading = new None();
        $lines = [];
        $isInCode = false;

        foreach (explode("\n", $body) as $line) {
            $isFence = str_starts_with(ltrim($line), self::FENCE);
            $isInCode = $isFence ? ! $isInCode : $isInCode;

            if ($isInCode || ! str_starts_with($line, self::HEADING)) {
                $lines[] = $line;

                continue;
            }

            $sections[] = new HelpSection(count($sections), $heading, implode("\n", $lines));
            $heading = new Some(trim(substr($line, strlen(self::HEADING))));
            $lines = [];
        }

        return [...$sections, new HelpSection(count($sections), $heading, implode("\n", $lines))];
    }
}
