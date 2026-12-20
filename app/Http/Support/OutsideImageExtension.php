<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Option;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;
use Override;
use Stringable;

/**
 * Shows an image of another site as a link to it, as loading it would show that site who reads the text and when.
 */
final readonly class OutsideImageExtension implements ExtensionInterface, NodeRendererInterface
{
    /**
     * The place before the library's own way to show an image.
     */
    private const int PRIORITY = 10;

    public function __construct(private string $journalHost) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addRenderer(Image::class, $this, self::PRIORITY);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): Stringable|string|null
    {
        Image::assertInstanceOf($node);

        /**
         * @var Image $node
         */
        if (! $this->isOutside($node)) {
            return null;
        }

        $words = self::wordsOf($node);

        if (self::isInLink($node)) {
            return $words;
        }

        return new HtmlElement('a', [
            'href' => $node->getUrl(),
            'rel' => 'noopener noreferrer',
            'target' => '_blank',
        ], $words);
    }

    /**
     * Whether the picture stands on another site than the journal's own.
     */
    private function isOutside(Image $image): bool
    {
        $host = parse_url($image->getUrl(), PHP_URL_HOST);

        return is_string($host) && $host !== $this->journalHost;
    }

    /**
     * The words that stand for the picture: its description, or else its address.
     */
    private static function wordsOf(Image $image): string
    {
        $description = trim(StringContainerHelper::getChildText($image));

        return Xml::escape(Option::fromValue($description)->getOrElse($image->getUrl()));
    }

    /**
     * Whether the image stands in a link already.
     */
    private static function isInLink(Node $node): bool
    {
        $parent = $node->parent();

        return $parent instanceof Link || ($parent instanceof Node && self::isInLink($parent));
    }
}
