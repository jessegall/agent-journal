<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Dom\Element;
use Dom\HTMLDocument;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Str;

/**
 * Reads which icons a page names in its head.
 */
final readonly class IconLinkReader
{
    /**
     * What names an icon.
     */
    private const string SELECTOR = 'link[rel~="icon"][href], link[rel="apple-touch-icon"][href]';

    /**
     * The side of an icon for a phone that names none.
     */
    private const int PHONE_SIDE = 180;

    /**
     * The addresses of the images of the page, the largest first. A drawing in SVG is left out, as it is never kept.
     *
     * @param  string  $html
     * @param  string  $page  the address of the page
     * @return list<string>
     */
    public static function of(string $html, string $page): array
    {
        if (Str::of($html)->trim()->isEmpty()) {
            return [];
        }

        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $links = array_filter(iterator_to_array($document->querySelectorAll(self::SELECTOR)), self::isImage(...));

        usort(
            $links,
            static fn (Element $first, Element $second): int => self::sideOf($second) <=> self::sideOf($first),
        );

        $addresses = [];

        foreach ($links as $link) {
            $addresses = [...$addresses, ...self::absolute((string) $link->getAttribute('href'), $page)];
        }

        return $addresses;
    }

    /**
     * Whether the link names something else than a drawing in SVG.
     */
    private static function isImage(Element $link): bool
    {
        $path = Str::before((string) $link->getAttribute('href'), '?');

        return $link->getAttribute('type') !== 'image/svg+xml' && ! Str::endsWith(Str::lower($path), '.svg');
    }

    /**
     * How many pixels wide the link says its image is, or what its sort of icon usually is.
     */
    private static function sideOf(Element $link): int
    {
        $side = (int) $link->getAttribute('sizes');

        if ($side === 0 && $link->getAttribute('rel') === 'apple-touch-icon') {
            return self::PHONE_SIDE;
        }

        return $side;
    }

    /**
     * The address a page means with a link; none for a link that is no address.
     *
     * @param  string  $link
     * @param  string  $page  the address of the page
     * @return Option<string>
     */
    public static function absolute(string $link, string $page): Option
    {
        try {
            $address = UriResolver::resolve(Utils::uriFor($page), Utils::uriFor($link));
        } catch (MalformedUriException) {
            return new None();
        }

        return new Some((string) $address);
    }
}
