<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Option;
use App\Http\Data\OutlineEntryData;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Markdown made into HTML that shows the text and runs nothing: raw HTML escaped and unsafe links dropped.
 */
final readonly class SafeMarkdown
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
     * The text as safe HTML.
     */
    public static function htmlOf(string $markdown): string
    {
        return (string) str($markdown)->markdown(self::OPTIONS, [new HeadingPermalinkExtension()]);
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
                $entries[] = OutlineEntryData::from([
                    'level' => $node->getLevel(),
                    'text' => StringContainerHelper::getChildText($node),
                    'anchor' => (string) $node->data->get('attributes/id'),
                ]);
            }
        }

        return $entries;
    }

    /**
     * The text as blocks, parsed once: the code blocks at its top level apart, with their text, and the safe HTML of
     * everything between them; one block of HTML for a text without a code block.
     *
     * @param  string  $markdown
     * @return list<MarkdownBlock>
     */
    public static function blocksOf(string $markdown): array
    {
        $environment = self::environment();
        $document = new MarkdownParser($environment)->parse($markdown);
        $renderer = new HtmlRenderer($environment);

        return self::blocksAmong($renderer, $document->children());
    }

    /**
     * The code blocks among the nodes apart, and the safe HTML of the nodes between them.
     *
     * @param  HtmlRenderer  $renderer
     * @param  iterable<Node>  $nodes
     * @return list<MarkdownBlock>
     */
    private static function blocksAmong(HtmlRenderer $renderer, iterable $nodes): array
    {
        $blocks = [];
        $between = [];

        foreach ($nodes as $node) {
            $isCode = $node instanceof FencedCode || $node instanceof IndentedCode;

            if ($isCode) {
                $blocks = [
                    ...$blocks,
                    ...self::htmlBlockOf($renderer, $between),
                    new MarkdownBlock(code: Option::fromValue($node->getLiteral())),
                ];

                $between = [];

                continue;
            }

            $between[] = $node;
        }

        return [
            ...$blocks,
            ...self::htmlBlockOf($renderer, $between),
        ];
    }

    /**
     * The safe HTML of the nodes as one block; none for no nodes.
     *
     * @param  HtmlRenderer  $renderer
     * @param  list<Node>  $nodes
     * @return list<MarkdownBlock>
     */
    private static function htmlBlockOf(HtmlRenderer $renderer, array $nodes): array
    {
        if ($nodes === []) {
            return [];
        }

        return [
            new MarkdownBlock(Option::fromValue((string) $renderer->renderNodes($nodes))),
        ];
    }

    /**
     * The parsing setup the HTML and the outline share, with an id on every heading.
     */
    private static function environment(): Environment
    {
        $environment = new Environment(self::OPTIONS);

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        return $environment;
    }
}
