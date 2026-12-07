<?php

declare(strict_types=1);

namespace App\Support;

use App\Skills\Exceptions\ContentMissing;
use App\Skills\Exceptions\ContentTooLarge;
use App\Skills\Exceptions\MarkdownInvalid;
use App\Support\Data\TextExcerpt;
use App\Support\Data\TextSelection;
use App\Support\Exceptions\TextLineTooLong;
use App\Support\Exceptions\TextMatchInvalid;
use App\Support\Text\Data\Section;
use App\Support\Text\Exceptions\SectionMissing;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\InlinesOnly\InlinesOnlyExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Node;

/**
 * The Markdown body of a document or report: checked when it is made, read by sections, and rendered to safe HTML.
 * Line endings become LF; every other character is kept as written.
 */
final readonly class MarkdownText
{
    public const int BODY_BYTES = 2_097_152;

    public const int COMMENT_BYTES = 16_384;

    /**
     * The blocks a rendered body marks with their source lines.
     */
    private const array MARKED_BLOCKS = [
        Heading::class,
        Paragraph::class,
        ListItem::class,
        FencedCode::class,
        IndentedCode::class,
    ];

    /**
     * @param  list<Section>  $sections
     */
    private function __construct(public string $text, public array $sections) {}

    /**
     * @throws MarkdownInvalid|ContentMissing|ContentTooLarge
     */
    public static function body(string $text): self
    {
        return self::parseBody($text, true);
    }

    public static function workingBody(string $text): self
    {
        return self::parseBody($text, false);
    }

    private static function parseBody(string $text, bool $isClosedCodeBlock): self
    {
        $normalised = self::checkedText($text, 'body', self::BODY_BYTES);

        return new self($normalised, self::outlineOf($normalised, $isClosedCodeBlock));
    }

    /**
     * A comment's text: valid UTF-8, not blank, at most COMMENT_BYTES long, with LF line ends.
     *
     * @throws MarkdownInvalid|ContentMissing|ContentTooLarge
     */
    public static function comment(string $text): string
    {
        return self::checkedText($text, 'comment', self::COMMENT_BYTES);
    }

    /**
     * The text with its line ends made \n, refused when it is not UTF-8, blank, or larger than the byte limit.
     */
    private static function checkedText(string $text, string $field, int $byteLimit): string
    {
        if (! self::hasUtf8Encoding($text)) {
            throw MarkdownInvalid::encoding();
        }

        $normalised = str_replace(["\r\n", "\r"], "\n", $text);

        if (self::isBlankMarkdown($normalised)) {
            throw ContentMissing::field($field);
        }

        if (self::exceedsByteLimit($normalised, $byteLimit)) {
            throw ContentTooLarge::field($field, $byteLimit.' bytes');
        }

        return $normalised;
    }

    /**
     * @throws SectionMissing
     */
    public function section(int $number): Section
    {
        return $this->sections[$number - 1] ?? throw SectionMissing::number($number, count($this->sections));
    }

    /**
     * @return list<Section>
     */
    public function sectionsNamed(string $heading): array
    {
        $matching = array_filter($this->sections, fn (Section $section) => $section->isNamed($heading));

        return array_values($matching);
    }

    /**
     * The sections reached by an exact heading path, such as ["Failure", "Retry"]: each heading nested under the one
     * before it. Headings inside code blocks are no headings.
     *
     * @param  list<string>  $path
     * @return list<Section>
     */
    public function sectionsAtPath(array $path): array
    {
        $found = $this->findSectionsAtPath($path);

        return $found;
    }

    /**
     * The section headed so, when exactly one is.
     *
     * @throws SectionMissing
     */
    public function sectionNamed(string $heading): Section
    {
        $named = $this->sectionsNamed($heading);

        return match (count($named)) {
            0 => throw SectionMissing::named($heading),
            1 => $named[0],
            default => throw SectionMissing::ambiguous($heading, self::numbersOf($named)),
        };
    }

    /**
     * @param  list<Section>  $sections
     * @return list<int>
     */
    private static function numbersOf(array $sections): array
    {
        return array_map(fn (Section $section) => $section->number, $sections);
    }

    /**
     * Each section as its number and heading, in order.
     *
     * @return list<string>
     */
    public function outline(): array
    {
        return array_map(fn (Section $section) => "{$section->number} {$section->heading}", $this->sections);
    }

    /**
     * Each section as its number, heading and line span, in order.
     *
     * @return list<string>
     */
    public function outlineWithLines(): array
    {
        return array_map(
            fn (
                Section $section,
            ) => "{$section->number} {$section->heading} (lines {$section->firstLine}-{$section->lastLine})",
            $this->sections,
        );
    }

    /**
     * The selected lines, cut at TextExcerpt's bound unless the whole is asked for; bullets and word matches keep their
     * line numbers.
     *
     * @throws SectionMissing
     */
    public function excerpt(TextSelection $selection): TextExcerpt
    {
        $lines = explode("\n", $this->text);
        $section = $this->selectedSection($selection);
        $first = $section->firstLine ?? $selection->firstLine ?? 1;
        $length = count($lines);
        $last = min($length, $section->lastLine ?? $selection->lastLine ?? $length);
        $numbered = $this->excerptLines($lines, $first, $last, $selection);

        return self::bounded($numbered, $first, $last, $selection->isWholeText);
    }

    /**
     * @param  array<int, string>  $numbered
     */
    private static function bounded(array $numbered, int $first, int $last, bool $isWholeText): TextExcerpt
    {
        $taken = [];
        $bytes = 0;

        foreach ($numbered as $number => $line) {
            $full = ! $isWholeText
                && (count($taken) >= TextExcerpt::LINES || $bytes + strlen($line) + 1 > TextExcerpt::BYTES);

            $cannotFitFirstLine = $full && $taken === [];

            if ($cannotFitFirstLine) {
                throw TextLineTooLong::at($number, TextExcerpt::BYTES);
            }

            if ($full) {
                return new TextExcerpt(implode("\n", $taken), $first, $number - 1, $number);
            }

            $taken[] = $line;
            $bytes += strlen($line) + 1;
        }

        return new TextExcerpt(implode("\n", $taken), $first, $last);
    }

    /**
     * The section a caller names, by its number or by its exact heading.
     *
     * @throws SectionMissing
     */
    public function sectionBy(string $numberOrHeading): Section
    {
        if ($this->isSectionNumber($numberOrHeading)) {
            return $this->section(
                (int) $numberOrHeading,
            );
        }

        return $this->sectionNamed($numberOrHeading);
    }

    /**
     * The text with one section's lines replaced; the heading stays unless the new text starts with one of the same
     * level. Every other section is kept byte for byte.
     *
     * @throws SectionMissing|MarkdownInvalid|ContentMissing|ContentTooLarge
     */
    public function withSectionReplaced(int $number, string $text): self
    {
        $section = $this->section($number);
        $lines = explode("\n", $this->text);

        $replacement = self::replacementLines($section, $number, $text, $lines);

        $lines = self::spliceSection($lines, $section, $replacement);

        return self::workingBody(implode("\n", $lines));
    }

    /**
     * The text with the section named by its number or exact heading replaced.
     *
     * @throws SectionMissing|MarkdownInvalid|ContentMissing|ContentTooLarge
     */
    public function withNamedSectionReplaced(string $numberOrHeading, string $text): self
    {
        return $this->withSectionReplaced($this->sectionBy($numberOrHeading)->number, $text);
    }

    /**
     * The text with one exact piece replaced; it must appear exactly once.
     *
     * @throws TextMatchInvalid|MarkdownInvalid|ContentMissing|ContentTooLarge
     */
    public function withTextReplaced(string $old, string $new): self
    {
        $count = substr_count($this->text, $old);

        if ($this->hasNoUniqueMatch($old, $count)) {
            throw TextMatchInvalid::count($count);
        }

        return self::workingBody(str_replace($old, $new, $this->text));
    }

    /**
     * The lines from first to last, counted from 1.
     */
    public function lines(int $first, int $last): string
    {
        return self::linesOf($this->text, $first, $last);
    }

    /**
     * The lines of a text from first to last, counted from 1.
     */
    public static function linesOf(string $text, int $first, int $last): string
    {
        $count = $last - $first + 1;
        $allLines = explode("\n", $text);
        $lines = array_slice($allLines, $first - 1, $count);

        return implode("\n", $lines);
    }

    /**
     * HTML that shows the text and runs nothing: raw HTML escaped, unsafe links dropped, images shown as links. Each
     * heading, paragraph, list item and code block carries the source lines it came from, counted from the first line.
     */
    public function toSafeHtml(int $firstLine = 1): string
    {
        return self::rendered($this->text, $firstLine);
    }

    /**
     * HTML for any Markdown text, such as a comment, made safe the same way as a body, without source lines.
     */
    public static function safeHtmlOf(string $text): string
    {
        return self::rendered($text);
    }

    /**
     * HTML for one line of Markdown drawn inside a block of its own, such as a document's paragraph: its emphasis, code
     * and links, with no paragraph around it, made safe the same way as a body.
     */
    public static function inlineHtmlOf(string $text): string
    {
        $environment = self::safeEnvironment([]);

        $environment->addExtension(new InlinesOnlyExtension());

        return rtrim(self::converted($environment, $text), "\n");
    }

    /**
     * HTML for a message, made safe as any body, where each line break the writer made stays a line break, as a message
     * is written line by line.
     */
    public static function messageHtmlOf(string $text): string
    {
        return self::converted(self::coreEnvironment(['renderer' => ['soft_break' => "<br />\n"]]), $text);
    }

    /**
     * HTML for text shown to the public through a share: safe as any body, and with every link that does not leave for
     * an http or https address shown as its plain text, since no server-approved path stands behind it.
     */
    public static function publicHtmlOf(string $text): string
    {
        $rendered = self::rendered($text);

        return (string) preg_replace_callback(
            '/<a rel="noopener noreferrer" href="([^"]*)">(.*?)<\/a>/s',
            fn (array $link) => preg_match('/^https?:\/\//i', html_entity_decode($link[1])) === 1 ? $link[0] : $link[2],
            $rendered,
        );
    }

    /**
     * Renders safely; with a first line, each block is marked with its source lines after that offset. Raw HTML is
     * escaped, so an author can never write these marks.
     */
    private static function rendered(string $text, int|null $firstLine = null): string
    {
        $environment = self::coreEnvironment([]);

        if ($firstLine !== null) {
            $environment->addEventListener(
                DocumentParsedEvent::class,
                fn (DocumentParsedEvent $event) => self::markSourceLines($event->getDocument(), $firstLine),
            );
        }

        return self::converted($environment, $text);
    }

    /**
     * The text converted in the environment, with each image shown as a link and every link opened safely.
     */
    private static function converted(Environment $environment, string $text): string
    {
        return self::withSafeLinks((string) new MarkdownConverter($environment)->convert($text));
    }

    /**
     * A safe environment that reads the whole of CommonMark: blocks as well as inline text.
     *
     * @param  array<string, mixed>  $settings
     */
    private static function coreEnvironment(array $settings): Environment
    {
        $environment = self::safeEnvironment($settings);
        $environment->addExtension(new CommonMarkCoreExtension());

        return $environment;
    }

    /**
     * An environment that escapes raw HTML and drops unsafe links, with the given settings beside them.
     *
     * @param  array<string, mixed>  $settings
     */
    private static function safeEnvironment(array $settings): Environment
    {
        return new Environment(['html_input' => 'escape', 'allow_unsafe_links' => false, ...$settings]);
    }

    /**
     * Rendered HTML with each image shown as a link and every link opened without its opener or referrer.
     */
    private static function withSafeLinks(string $html): string
    {
        $imagesAsLinks = (string) preg_replace(
            '/<img src="([^"]*)" alt="([^"]*)"[^>]*>/',
            '<a href="$1" rel="noopener noreferrer">$2</a>',
            $html,
        );

        return (string) preg_replace('/<a href="/', '<a rel="noopener noreferrer" href="', $imagesAsLinks);
    }

    /**
     * Gives every marked block its first and last source line, shifted so the text's own first line is firstLine.
     */
    private static function markSourceLines(Document $document, int $firstLine): void
    {
        foreach ($document->iterator() as $node) {
            if (! self::hasSourceRange($node)) {
                continue;
            }

            $node->data->set('attributes/data-source-first', (string) ($node->getStartLine() + $firstLine - 1));
            $node->data->set('attributes/data-source-last', (string) ($node->getEndLine() + $firstLine - 1));
        }
    }

    /**
     * @phpstan-assert-if-true =AbstractBlock $node
     * @phpstan-assert-if-true !=null $node->getStartLine()
     * @phpstan-assert-if-true !=null $node->getEndLine()
     */
    private static function hasSourceRange(Node $node): bool
    {
        return in_array($node::class, self::MARKED_BLOCKS, true)
            && $node instanceof AbstractBlock
            && $node->getStartLine() !== null
            && $node->getEndLine() !== null;
    }

    /**
     * The lines without the blank lines that end them, which separate a section from the next or end the text.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function withoutTrailingBlankLines(array $lines): array
    {
        while ($lines !== [] && trim($lines[array_key_last($lines)]) === '') {
            array_pop($lines);
        }

        return $lines;
    }

    /**
     * The sections of the text: a preamble before the first heading, then one per ATX or setext heading outside
     * code blocks, each running to the next heading of the same or a higher level.
     *
     * @return list<Section>
     *
     * @throws MarkdownInvalid
     */
    private static function outlineOf(string $text, bool $isClosedCodeBlock): array
    {
        $lines = explode("\n", $text);
        $headings = [];
        $codeBlockMarker = null;
        $markerLine = 0;

        foreach ($lines as $index => $line) {
            $hasCodeFence = preg_match('/^ {0,3}(`{3,}|~{3,})(.*)$/', $line, $marker) === 1;

            if ($hasCodeFence) {
                if ($codeBlockMarker === null) {
                    $codeBlockMarker = $marker[1];
                    $markerLine = $index + 1;
                } elseif (self::closesCodeBlock($marker[1], $marker[2], $codeBlockMarker)) {
                    $codeBlockMarker = null;
                }

                continue;
            }

            if ($codeBlockMarker !== null) {
                continue;
            }

            $level = self::headingLevel($line);

            $hasHeading = $level > 0;

            if ($hasHeading) {
                $headings[] = [
                    $index + 1,
                    $level,
                    trim((string) preg_replace('/^ {0,3}#{1,6}\s*|\s*#*\s*$/', '', $line)),
                ];

                continue;
            }

            $setext = preg_match(
                '/^ {0,3}(=+|-+)\s*$/',
                $line,
                $underline,
            ) === 1 && $index > 0 && trim($lines[$index - 1]) !== '';

            if ($setext) {
                $headings[] = [
                    $index,
                    $underline[1][0] === '=' ? 1 : 2,
                    trim($lines[$index - 1]),
                ];
            }
        }

        if (self::hasFencedCodeBlock($isClosedCodeBlock, $codeBlockMarker)) {
            throw MarkdownInvalid::unclosedCodeBlock($markerLine);
        }

        return self::sectionsFrom($headings, count($lines));
    }

    /**
     * @param  list<array{int, int, string}>  $headings  each heading's first line, level and text
     * @return list<Section>
     */
    private static function sectionsFrom(array $headings, int $lineCount): array
    {
        $sections = [];
        $firstHeadingLine = $headings[0][0] ?? $lineCount + 1;

        $hasPreamble = $firstHeadingLine > 1;

        if ($hasPreamble) {
            $sections[] = Section::preamble($firstHeadingLine - 1);
        }

        $ends = [];
        $next = array_fill(0, 6, $lineCount + 1);

        foreach (array_reverse($headings, true) as $position => [$line, $level]) {
            $ends[$position] = min($lineCount + 1, ...array_slice($next, 0, $level)) - 1;
            $next[$level - 1] = $line;
        }

        foreach ($headings as $position => [$line, $level, $heading]) {
            $sections[] = new Section(count($sections) + 1, $level, $heading, $line, $ends[$position]);
        }

        return $sections;
    }

    private static function headingLevel(string $line): int
    {
        $hasHeading = preg_match('/^ {0,3}(#{1,6})(\s|$)/', $line, $hashes) === 1;

        if ($hasHeading) {
            return strlen($hashes[1]);
        }

        return 0;
    }

    private function selectedSection(TextSelection $selection): Section|null
    {
        if ($selection->section === null) {
            return null;
        }

        return $this->sectionBy($selection->section);
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function replacementLines(Section $section, int $number, string $text, array $lines): array
    {
        $trimmed = rtrim($text, "\n");
        $normalised = str_replace(["\r\n", "\r"], "\n", $trimmed);
        $replacement = explode("\n", $normalised);

        $newLevel = self::headingLevel($replacement[0]);

        if (self::hasHeading($section)) {
            if (self::hasNoNewHeading($newLevel)) {
                $replacement = [
                    $lines[$section->firstLine - 1],
                    ...$replacement,
                ];
            }

            if (self::hasChangedHeadingLevel($newLevel, $section)) {
                throw SectionMissing::levelChanged($number);
            }
        }

        return $replacement;
    }

    /**
     * @param  list<string>  $lines
     * @param  list<string>  $replacement
     * @return list<string>
     */
    private static function spliceSection(array $lines, Section $section, array $replacement): array
    {
        $replaced = array_slice($lines, $section->firstLine - 1, $section->lastLine - $section->firstLine + 1);
        $blankLinesAfter = count($replaced) - count(self::withoutTrailingBlankLines($replaced));

        $offset = $section->firstLine - 1;
        $length = count($replaced);

        array_splice(
            $lines,
            $offset,
            $length,
            [...$replacement, ...array_fill(0, $blankLinesAfter, '')],
        );

        return $lines;
    }

    /**
     * @param  list<string>  $lines
     * @return array<int, string>
     */
    private function excerptLines(array $lines, int $first, int $last, TextSelection $selection): array
    {
        $numbered = [];

        for ($number = $first; $number <= $last; $number++) {
            $line = $lines[$number - 1];

            $kept = (! $selection->bullets || preg_match('/^\s*([-*+]|\d+[.)])\s/', $line) === 1)
                && ($selection->words === null || mb_stripos($line, $selection->words) !== false);

            if ($kept) {
                $numbered[$number] = $selection->isFiltered() ? "{$number}: {$line}" : $line;
            }
        }

        return $numbered;
    }

    /**
     * @param  list<string>  $path
     * @return list<Section>
     */
    private function findSectionsAtPath(array $path): array
    {
        $found = [];
        $open = [];

        foreach ($this->sections as $section) {
            if (! self::hasHeading($section)) {
                continue;
            }

            while ($open !== [] && $open[array_key_last($open)]->level >= $section->level) {
                array_pop($open);
            }

            $open[] = $section;

            if (self::matchesSectionPath($open, $path)) {
                $found[] = $section;
            }
        }

        return $found;
    }

    private static function exceedsByteLimit(string $normalised, int $byteLimit): bool
    {
        return strlen($normalised) > $byteLimit;
    }

    private static function closesCodeBlock(string $marker, string $remainder, string $opening): bool
    {
        return str_starts_with($marker, $opening) && trim($remainder) === '';
    }

    /**
     * @param list<Section> $open
     * @param list<string> $path
     */
    private static function matchesSectionPath(array $open, array $path): bool
    {
        return array_map(fn (Section $heading) => $heading->heading, $open) === $path;
    }

    private static function hasUtf8Encoding(string $text): bool
    {
        return (bool) (mb_check_encoding($text, 'UTF-8'));
    }

    private static function isBlankMarkdown(string $normalised): bool
    {
        return trim($normalised) === '';
    }

    private function isSectionNumber(string $numberOrHeading): bool
    {
        return ctype_digit($numberOrHeading);
    }

    /** @phpstan-assert-if-false !='' $old */
    private function hasNoUniqueMatch(string $old, int $count): bool
    {
        return $old === '' || $count !== 1;
    }

    /** @phpstan-assert-if-true !=null $codeBlockMarker */
    private static function hasFencedCodeBlock(bool $isClosedCodeBlock, mixed $codeBlockMarker): bool
    {
        return $isClosedCodeBlock && $codeBlockMarker !== null;
    }

    private static function hasHeading(\App\Support\Text\Data\Section $section): bool
    {
        return $section->level > 0;
    }

    private static function hasNoNewHeading(int $newLevel): bool
    {
        return $newLevel === 0;
    }

    private static function hasChangedHeadingLevel(int $newLevel, \App\Support\Text\Data\Section $section): bool
    {
        return $newLevel > 0 && $newLevel !== $section->level;
    }
}
