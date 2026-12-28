<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * What names an icon, the larger ones for a phone last.
     */
    private const array SELECTORS = ['link[rel~="icon"][href]', 'link[rel="apple-touch-icon"][href]'];

    /**
     * The addresses of the icons of the page, in the order they are best to try.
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
        $addresses = [];

        foreach (self::SELECTORS as $selector) {
            foreach ($document->querySelectorAll($selector) as $link) {
                $addresses = [...$addresses, ...self::absolute((string) $link->getAttribute('href'), $page)];
            }
        }

        return $addresses;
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
