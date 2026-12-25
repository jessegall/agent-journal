<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\OutlineEntryData;
use App\Http\Data\Reading\ReadingBlockData;
use App\Http\Data\Reading\ReadingCodeData;
use App\Http\Data\Reading\ReadingFoldData;
use App\Http\Enums\CodeLanguage;
use Closure;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;

/**
 * A Markdown text as a reading page shows it: its title from the first heading, the line that sums it up from the
 * paragraph below that, its headings, and its blocks. A quote that opens with [!NOTE] is a note, a details element
 * folds, and fenced codes that follow each other with a name after their language are one example in several languages.
 */
final readonly class ReadingText
{
    /**
     * The words that make a quote a note, as GitHub writes them.
     */
    private const string NOTE_MARK = '[!NOTE]';

    private const string FOLD_START = '<details>';

    private const string FOLD_END = '</details>';

    /**
     * The level of the headings a page is divided by.
     */
    private const int HEADING_LEVEL = 2;

    /**
     * @param  string  $title
     * @param  Option<string>  $summary  as safe HTML
     * @param  list<ReadingBlockData>  $blocks
     * @param  list<OutlineEntryData>  $outline
     */
    private function __construct(
        public string $title,
        public Option $summary,
        public array $blocks,
        public array $outline,
    ) {}

    /**
     * Reads the Markdown text, each of its links led to the address the closure gives for the one written.
     *
     * @param  string  $markdown
     * @param  Closure(string): string  $addressOf
     * @return self
     */
    public static function of(string $markdown, Closure $addressOf): self
    {
        $nodes = iterator_to_array(SafeMarkdown::documentOf($markdown, $addressOf)->children(), false);
        $title = self::titleIn($nodes);
        $body = $title->isDefined() ? array_slice($nodes, 1) : $nodes;
        $summary = self::summaryIn($body);
        $text = $summary->isDefined() ? array_slice($body, 1) : $body;

        return new self($title->getOrElse(''), $summary, self::blocksOf($text), self::outlineOf($text));
    }

    /**
     * The words of the heading the text opens with; none for a text that opens with something else.
     *
     * @param  list<Node>  $nodes
     * @return Option<string>
     */
    private static function titleIn(array $nodes): Option
    {
        $first = $nodes[0] ?? null;

        if (! $first instanceof Heading || $first->getLevel() !== 1) {
            return new None();
        }

        return new Some(StringContainerHelper::getChildText($first));
    }

    /**
     * The paragraph the text goes on with, as safe HTML without the paragraph around it; none for a text that goes on
     * with something else.
     *
     * @param  list<Node>  $nodes
     * @return Option<string>
     */
    private static function summaryIn(array $nodes): Option
    {
        $first = $nodes[0] ?? null;

        if (! $first instanceof Paragraph) {
            return new None();
        }

        return new Some(SafeMarkdown::htmlOfNodes($first->children()));
    }

    /**
     * The headings that divide the text, each with the id of its place.
     *
     * @param  list<Node>  $nodes
     * @return list<OutlineEntryData>
     */
    private static function outlineOf(array $nodes): array
    {
        $entries = [];

        foreach ($nodes as $node) {
            if ($node instanceof Heading && $node->getLevel() === self::HEADING_LEVEL) {
                $entries[] = SafeMarkdown::outlineEntryOf($node);
            }
        }

        return $entries;
    }

    /**
     * The pieces of the text as blocks, in order.
     *
     * @param  list<Node>  $nodes
     * @return list<ReadingBlockData>
     */
    private static function blocksOf(array $nodes): array
    {
        $blocks = [];
        $at = 0;

        while ($at < count($nodes)) {
            $codes = self::codesFrom($nodes, $at);
            $foldLength = self::foldLengthFrom($nodes, $at);

            $blocks[] = match (true) {
                $codes !== [] => ReadingBlockData::from(['codes' => $codes]),
                $foldLength > 0 => self::foldOf(array_slice($nodes, $at, $foldLength)),
                default => self::blockOf($nodes[$at]),
            };

            $at += max(1, count($codes), $foldLength);
        }

        return $blocks;
    }

    /**
     * The code examples that start here: one alone, or all that follow each other and each have a name of their own;
     * none when something else stands here.
     *
     * @param  list<Node>  $nodes
     * @param  int  $from
     * @return list<ReadingCodeData>
     */
    private static function codesFrom(array $nodes, int $from): array
    {
        $codes = [];

        for ($at = $from; $at < count($nodes); $at++) {
            $node = $nodes[$at];
            $isNext = $codes === [] || ($node instanceof FencedCode && self::nameOf($node) !== '');

            if (! $isNext || ! ($node instanceof FencedCode || $node instanceof IndentedCode)) {
                break;
            }

            $codes[] = self::codeOf($node);

            if ($node instanceof IndentedCode || self::nameOf($node) === '') {
                break;
            }
        }

        return $codes;
    }

    /**
     * The code with its language, under the name that stands after the language, or else the language's own.
     */
    private static function codeOf(FencedCode|IndentedCode $node): ReadingCodeData
    {
        $isFenced = $node instanceof FencedCode;
        $language = $isFenced ? strtolower($node->getInfoWords()[0] ?? '') : '';
        $name = $isFenced ? self::nameOf($node) : '';

        return ReadingCodeData::from([
            'label' => $name === '' ? self::labelOf($language) : $name,
            'language' => $language,
            'code' => rtrim($node->getLiteral(), "\n"),
        ]);
    }

    /**
     * The name written after the language of a fenced code, such as Node.js; blank for none.
     */
    private static function nameOf(FencedCode $node): string
    {
        return implode(' ', array_slice($node->getInfoWords(), 1));
    }

    /**
     * The name of the language as people write it; the word itself for one the journal does not know.
     */
    private static function labelOf(string $language): string
    {
        return CodeLanguage::ofExtension($language)
            ->map(static fn (CodeLanguage $known): string => $known->label())
            ->getOrElse($language);
    }

    /**
     * How many pieces the fold that starts here takes, its first and last line with it; 0 when none starts here.
     *
     * @param  list<Node>  $nodes
     * @param  int  $from
     * @return int
     */
    private static function foldLengthFrom(array $nodes, int $from): int
    {
        if (! self::isHtmlWith($nodes[$from], self::FOLD_START)) {
            return 0;
        }

        for ($at = $from + 1; $at < count($nodes); $at++) {
            if (self::isHtmlWith($nodes[$at], self::FOLD_END)) {
                return $at - $from + 1;
            }
        }

        return 0;
    }

    /**
     * Whether the piece is written as HTML that opens with the words.
     */
    private static function isHtmlWith(Node $node, string $words): bool
    {
        return $node instanceof HtmlBlock && str_starts_with(trim($node->getLiteral()), $words);
    }

    /**
     * The fold with the words of its summary element and the pieces between its first and its last line.
     *
     * @param  list<Node>  $nodes
     * @return ReadingBlockData
     */
    private static function foldOf(array $nodes): ReadingBlockData
    {
        $first = $nodes[0];
        $label = $first instanceof HtmlBlock ? trim(strip_tags($first->getLiteral())) : '';

        return ReadingBlockData::from([
            'fold' => new ReadingFoldData($label, self::blocksOf(array_slice($nodes, 1, -1))),
        ]);
    }

    /**
     * The piece as a note without its mark, or as safe HTML.
     */
    private static function blockOf(Node $node): ReadingBlockData
    {
        $mark = $node instanceof BlockQuote ? self::noteMarkIn($node) : [];

        if ($mark === []) {
            return ReadingBlockData::from(['html' => SafeMarkdown::htmlOfNodes([$node])]);
        }

        foreach ($mark as $piece) {
            $piece->detach();
        }

        return ReadingBlockData::from(['note' => SafeMarkdown::htmlOfNodes($node->children())]);
    }

    /**
     * The pieces of the first line of a quote that make it a note; none for a plain quote.
     *
     * @param  BlockQuote  $quote
     * @return list<Node>
     */
    private static function noteMarkIn(BlockQuote $quote): array
    {
        $line = [];

        foreach ($quote->firstChild()?->children() ?? [] as $piece) {
            $line[] = $piece;

            if ($piece instanceof Newline) {
                break;
            }
        }

        $words = implode('', array_map(StringContainerHelper::getChildText(...), $line));

        return $words === self::NOTE_MARK ? $line : [];
    }
}
