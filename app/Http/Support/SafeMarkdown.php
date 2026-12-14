<?php

declare(strict_types=1);

namespace App\Http\Support;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Markdown made into HTML that shows the text and runs nothing: raw HTML escaped and unsafe links dropped.
 */
final readonly class SafeMarkdown
{
    /**
     * How the text is made safe: HTML in it escaped and unsafe links refused.
     */
    private const array OPTIONS = [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
    ];

    /**
     * The text as safe HTML.
     */
    public static function htmlOf(string $markdown): string
    {
        return (string) str($markdown)->markdown(self::OPTIONS);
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
        $environment = new GithubFlavoredMarkdownConverter(self::OPTIONS)->getEnvironment();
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
                    MarkdownBlock::from(['code' => $node->getLiteral()]),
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
            MarkdownBlock::from(['html' => (string) $renderer->renderNodes($nodes)]),
        ];
    }
}
