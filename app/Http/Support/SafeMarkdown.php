<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\OutlineEntryData;
use Closure;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Markdown made into HTML that shows the text and runs nothing: raw HTML escaped, unsafe links dropped and an image of
 * another site shown as a link to it.
 */
final class SafeMarkdown
{
    /**
     * How the text is made safe: HTML in it escaped and unsafe links refused; each heading gets an id an outline links to.
     */
    private const array OPTIONS = [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
        'heading_permalink' => [
            'insert' => 'none',
            'apply_id_to_heading' => true,
            'id_prefix' => 'heading',
            'fragment_prefix' => 'heading',
        ],
    ];

    /**
     * The parsing setups made so far, by their way of breaking lines and the host of the journal.
     *
     * @var array<string, Environment>
     */
    private static array $environments = [];

    /**
     * The text as safe HTML.
     */
    public static function htmlOf(string $markdown, LineBreakStyle $lineBreaks = LineBreakStyle::Joined): string
    {
        return (string) new MarkdownConverter(self::environment($lineBreaks))->convert($markdown);
    }

    /**
     * The text as a reader sees it, on one line and without its marks.
     */
    public static function plainTextOf(string $markdown): string
    {
        return Str::squish(html_entity_decode(strip_tags(self::htmlOf($markdown)), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * The headings of the text in order, each with its level and the id its heading has in the HTML.
     *
     * @param  string  $markdown
     * @return list<OutlineEntryData>
     */
    public static function outlineOf(string $markdown): array
    {
        $document = new MarkdownParser(self::environment())->parse($markdown);
        $entries = [];

        foreach ($document->iterator() as $node) {
            if ($node instanceof Heading) {
                $entries[] = self::outlineEntryOf($node);
            }
        }

        return $entries;
    }

    /**
     * The heading of a parsed text with its level, its words and the id it has in the HTML.
     */
    public static function outlineEntryOf(Heading $heading): OutlineEntryData
    {
        return OutlineEntryData::from([
            'level' => $heading->getLevel(),
            'text' => StringContainerHelper::getChildText($heading),
            'anchor' => (string) $heading->data->get('attributes/id'),
        ]);
    }

    /**
     * The text as blocks: the code blocks at its top level apart, with their text, and the safe HTML of everything between
     * them; one block of HTML for a text without a code block.
     *
     * @param  string  $markdown
     * @param  LineBreakStyle  $lineBreaks
     * @return list<MarkdownBlock>
     */
    public static function blocksOf(string $markdown, LineBreakStyle $lineBreaks = LineBreakStyle::Joined): array
    {
        $paragraphs = self::paragraphsOf($markdown, $lineBreaks);

        return self::withJoinedHtml($paragraphs);
    }

    /**
     * The parsed text, each of its links led to the address the closure gives for the one written, before a link that
     * leaves the journal is marked.
     *
     * @param  string  $markdown
     * @param  Closure(string): string  $addressOf
     * @return Document
     */
    public static function documentOf(string $markdown, Closure $addressOf): Document
    {
        // A listener stays with its setup, so this text gets one of its own.
        $environment = self::newEnvironment(LineBreakStyle::Joined);

        $environment->addEventListener(
            DocumentParsedEvent::class,
            static fn (DocumentParsedEvent $parsed) => self::leadLinks($parsed->getDocument(), $addressOf),
        );

        return new MarkdownParser($environment)->parse($markdown);
    }

    /**
     * The parsed text of a shared copy, with no setup that leads anywhere: no link marks, ids or images of other sites.
     */
    public static function sharedDocumentOf(string $markdown): Document
    {
        return new MarkdownParser(self::sharedEnvironment())->parse($markdown);
    }

    /**
     * The HTML of a parsed text of a shared copy, without the raw HTML in it.
     */
    public static function sharedHtmlOf(Document $document): string
    {
        return (string) new HtmlRenderer(self::sharedEnvironment())->renderDocument($document);
    }

    /**
     * The safe HTML of pieces of a parsed text.
     *
     * @param  iterable<Node>  $nodes
     * @return string
     */
    public static function htmlOfNodes(iterable $nodes): string
    {
        return (string) new HtmlRenderer(self::environment())->renderNodes($nodes);
    }

    /**
     * Gives every link of the document the address the closure answers for it.
     *
     * @param  Document  $document
     * @param  Closure(string): string  $addressOf
     */
    private static function leadLinks(Document $document, Closure $addressOf): void
    {
        foreach ($document->iterator() as $node) {
            if ($node instanceof Link) {
                $node->setUrl($addressOf($node->getUrl()));
            }
        }
    }

    /**
     * The blocks with those of HTML that follow each other made one.
     *
     * @param  list<MarkdownBlock>  $paragraphs
     * @return list<MarkdownBlock>
     */
    private static function withJoinedHtml(array $paragraphs): array
    {
        $blocks = [];
        $between = [];

        foreach ($paragraphs as $block) {
            if ($block->code->isEmpty()) {
                $between[] = $block->html->get();

                continue;
            }

            $blocks = [...$blocks, ...self::htmlBlockOf($between), $block];
            $between = [];
        }

        return [...$blocks, ...self::htmlBlockOf($between)];
    }

    /**
     * The text as one block for each paragraph, list, heading, table and code block at its top level.
     *
     * @param  string  $markdown
     * @param  LineBreakStyle  $lineBreaks
     * @return list<MarkdownBlock>
     */
    public static function paragraphsOf(string $markdown, LineBreakStyle $lineBreaks = LineBreakStyle::Joined): array
    {
        $environment = self::environment($lineBreaks);
        $document = new MarkdownParser($environment)->parse($markdown);
        $renderer = new HtmlRenderer($environment);
        $blocks = [];

        foreach ($document->children() as $node) {
            $blocks[] = self::blockOf($renderer, $node);
        }

        return $blocks;
    }

    /**
     * The node as a block: the text of a code block, or the safe HTML of any other.
     */
    private static function blockOf(HtmlRenderer $renderer, Node $node): MarkdownBlock
    {
        if ($node instanceof FencedCode) {
            $language = Option::fromArraysValue($node->getInfoWords(), 0)->map(strtolower(...));
            $firstLine = self::firstLineOf($node);

            return new MarkdownBlock(code: new Some($node->getLiteral()), language: $language, firstLine: $firstLine);
        }

        if ($node instanceof IndentedCode) {
            return new MarkdownBlock(code: new Some($node->getLiteral()));
        }

        return new MarkdownBlock(new Some((string) $renderer->renderNodes([$node])));
    }

    /**
     * The first line of the file a code block says it holds, as in `ts lines=30-35`.
     *
     * @param  FencedCode  $node
     * @return Option<int>
     */
    private static function firstLineOf(FencedCode $node): Option
    {
        foreach (array_slice($node->getInfoWords(), 1) as $word) {
            if (preg_match('/^lines=(\d{1,7})(?:-\d{1,7})?$/', $word, $found) === 1) {
                return new Some((int) $found[1]);
            }
        }

        return new None();
    }

    /**
     * The pieces of HTML as one block; none for no pieces.
     *
     * @param  list<string>  $pieces
     * @return list<MarkdownBlock>
     */
    private static function htmlBlockOf(array $pieces): array
    {
        if ($pieces === []) {
            return [];
        }

        return [new MarkdownBlock(new Some(implode("\n", $pieces)))];
    }

    /**
     * The parsing setup the HTML and the outline share, made once for each host and way of breaking lines, as making it takes
     * longer than reading a message.
     */
    private static function environment(LineBreakStyle $lineBreaks = LineBreakStyle::Joined): Environment
    {
        $key = $lineBreaks->name.' '.self::journalHost();

        return self::$environments[$key] ??= self::newEnvironment($lineBreaks);
    }

    /**
     * A parsing setup nothing else uses, with an id on every heading.
     */
    private static function newEnvironment(LineBreakStyle $lineBreaks): Environment
    {
        $environment = new Environment(self::optionsWith($lineBreaks));

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new ExternalLinkExtension());
        $environment->addExtension(new OutsideImageExtension(self::journalHost()));
        $environment->addExtension(new ScrollingTableExtension());

        return $environment;
    }

    /**
     * The parsing setup of a shared copy, made once.
     */
    private static function sharedEnvironment(): Environment
    {
        return self::$environments['shared'] ??= self::newSharedEnvironment();
    }

    /**
     * A parsing setup that keeps plain elements alone and drops raw HTML.
     */
    private static function newSharedEnvironment(): Environment
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new ScrollingTableExtension());

        return $environment;
    }

    /**
     * The host the journal is opened at.
     */
    private static function journalHost(): string
    {
        return (string) parse_url(route('home'), PHP_URL_HOST);
    }

    /**
     * The options with what a single line break becomes. A link that leaves the journal opens in a new tab, which learns
     * nothing of the page it came from.
     *
     * @param  LineBreakStyle  $lineBreaks
     * @return array<string, mixed>
     */
    private static function optionsWith(LineBreakStyle $lineBreaks): array
    {
        return [
            ...self::OPTIONS,
            'renderer' => ['soft_break' => $lineBreaks->html()],
            'external_link' => [
                'internal_hosts' => [self::journalHost()],
                'open_in_new_window' => true,
            ],
        ];
    }
}
