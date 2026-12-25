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
 * folds, and code blocks that follow each other with a name after their language are one example in several languages.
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
     * @param  list<ReadingBlockData>  $blocks
     * @param  list<OutlineEntryData>  $outline
     * @param  Option<string>  $summary  as safe HTML
     */
    private function __construct(
        public array $blocks,
        public array $outline,
        public Option $summary = new None(),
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
        $titleCount = self::hasTitle($nodes) ? 1 : 0;
        $body = array_slice($nodes, $titleCount);
        $summary = self::summaryIn($body);
        $summaryCount = $summary->isDefined() ? 1 : 0;
        $text = array_slice($body, $summaryCount);

        return new self(self::blocksOf($text), self::outlineOf($text), $summary);
    }

    /**
     * Whether the text opens with a heading that is its title.
     *
     * @param  list<Node>  $nodes
     * @return bool
     */
    private static function hasTitle(array $nodes): bool
    {
        $first = $nodes[0] ?? null;

        return $first instanceof Heading && $first->getLevel() === 1;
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

        foreach (array_slice($nodes, $from) as $node) {
            $isCode = $node instanceof FencedCode || $node instanceof IndentedCode;
            $isNamed = self::nameOf($node)->isDefined();

            if (! $isCode || ($codes !== [] && ! $isNamed)) {
                break;
            }

            $codes[] = self::codeOf($node);

            if (! $isNamed) {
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
        $language = self::languageOf($node);

        return ReadingCodeData::from([
            'label' => self::nameOf($node)->getOrElse(self::labelOf($language)),
            'language' => $language,
            'code' => rtrim($node->getLiteral(), "\n"),
        ]);
    }

    /**
     * The language written above a code block, such as php; none for a code without one.
     *
     * @param  FencedCode|IndentedCode  $node
     * @return Option<string>
     */
    private static function languageOf(FencedCode|IndentedCode $node): Option
    {
        if ($node instanceof IndentedCode) {
            return new None();
        }

        return Option::fromArraysValue($node->getInfoWords(), 0)->map(strtolower(...));
    }

    /**
     * The name written after the language of a code block, such as Node.js; none for a code without one and for any other
     * piece.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private static function nameOf(Node $node): Option
    {
        if (! $node instanceof FencedCode) {
            return new None();
        }

        return Option::fromValue(implode(' ', array_slice($node->getInfoWords(), 1)));
    }

    /**
     * The usual name of the language; the word itself for one the journal does not know, and blank for
     * none.
     *
     * @param  Option<string>  $language
     * @return string
     */
    private static function labelOf(Option $language = new None()): string
    {
        return $language->flatMap(CodeLanguage::ofExtension(...))
            ->map(static fn (CodeLanguage $known): string => $known->label())
            ->orElse($language)
            ->getOrElse('');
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
        $blocks = self::blocksOf(array_slice($nodes, 1, -1));

        return ReadingBlockData::from(['fold' => ReadingFoldData::from([
            'label' => self::foldLabelOf($nodes[0]),
            'blocks' => $blocks,
        ])]);
    }

    /**
     * The words of the summary element in the first line of a fold.
     */
    private static function foldLabelOf(Node $line): string
    {
        if (! $line instanceof HtmlBlock) {
            return '';
        }

        return trim(strip_tags($line->getLiteral()));
    }

    /**
     * The piece as a note without its mark, or as safe HTML.
     */
    private static function blockOf(Node $node): ReadingBlockData
    {
        $mark = self::noteMarkIn($node);

        if ($mark === []) {
            return ReadingBlockData::from(['html' => SafeMarkdown::htmlOfNodes([$node])]);
        }

        foreach ($mark as $piece) {
            $piece->detach();
        }

        return ReadingBlockData::from(['note' => SafeMarkdown::htmlOfNodes($node->children())]);
    }

    /**
     * The pieces of the first line of a quote that make it a note; none for a plain quote and for anything else.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function noteMarkIn(Node $node): array
    {
        $paragraph = $node->firstChild();

        if (! $node instanceof BlockQuote || $paragraph === null) {
            return [];
        }

        $line = [];

        foreach ($paragraph->children() as $piece) {
            $line[] = $piece;

            if ($piece instanceof Newline) {
                break;
            }
        }

        $words = implode(array_map(StringContainerHelper::getChildText(...), $line));

        if ($words === self::NOTE_MARK) {
            return $line;
        }

        return [];
    }
}
