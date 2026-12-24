<?php

declare(strict_types=1);

namespace App\Http\Support;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableRenderer;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use Override;
use Stringable;

/**
 * Puts each table in a box of its own, so one that is too wide scrolls sideways and the text around it stays.
 */
final readonly class ScrollingTableExtension implements ExtensionInterface, NodeRendererInterface
{
    /**
     * The place before the library's own way to show a table.
     */
    private const int PRIORITY = 10;

    /**
     * The class of the box, the one the text editor gives it too.
     */
    private const string BOX_CLASS = 'tableWrapper';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addRenderer(Table::class, $this, self::PRIORITY);
    }

    /**
     * {@inheritDoc}
     *
     * @param  Table  $node
     * @param  ChildNodeRendererInterface  $childRenderer
     * @return Stringable
     */
    #[Override]
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): Stringable
    {
        $table = new TableRenderer()->render($node, $childRenderer);

        return new HtmlElement('div', ['class' => self::BOX_CLASS], $table);
    }
}
