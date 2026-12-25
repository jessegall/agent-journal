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
     * @param  list<ReadingBlockData>  $blocks
     * @param  list<OutlineEntryData>  $outline
     * @param  Option<string>  $summary  as safe HTML
     */
    private function __construct(
        public string $title,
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
        $title = self::titleIn($nodes);
        $body = array_slice($nodes, $title->isDefined() ? 1 : 0);
        $summary = self::summaryIn($body);
        $text = array_slice($body, $summary->isDefined() ? 1 : 0);

        return new self($title->getOrElse(''), self::blocksOf($text), self::outlineOf($text), $summary);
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

        foreach (array_slice($nodes, $from) as $node) {
            $isCode = $node instanceof FencedCode || $node instanceof IndentedCode;
            $isNamed = self::nameOf($node) !== '';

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
            'label' => Option::fromValue(self::nameOf($node))->getOrElse(self::labelOf($language)),
            'language' => $language,
            'code' => rtrim($node->getLiteral(), "\n"),
        ]);
    }

    /**
     * The language written above a fenced code, such as php; blank for none.
     */
    private static function languageOf(FencedCode|IndentedCode $node): string
    {
        if ($node instanceof IndentedCode) {
            return '';
        }

        return strtolower($node->getInfoWords()[0] ?? '');
    }

    /**
     * The name written after the language of a fenced code, such as Node.js; blank for a code without one and for any other
     * piece.
     */
    private static function nameOf(Node $node): string
    {
        if (! $node instanceof FencedCode) {
            return '';
        }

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
        $blocks = self::blocksOf(array_slice($nodes, 1, -1));

        return ReadingBlockData::from(['fold' => new ReadingFoldData(self::foldLabelOf($nodes[0]), $blocks)]);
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

        $words = implode('', array_map(StringContainerHelper::getChildText(...), $line));

        return $words === self::NOTE_MARK ? $line : [];
    }
}
