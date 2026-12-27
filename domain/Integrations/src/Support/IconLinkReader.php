<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Dom\HTMLDocument;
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
                $addresses[] = self::absolute((string) $link->getAttribute('href'), $page);
            }
        }

        return $addresses;
    }

    /**
     * The address a page means with a link: a whole one, or one on the site or beside the page.
     */
    public static function absolute(string $link, string $page): string
    {
        $site = 'https://'.parse_url($page, PHP_URL_HOST);

        return match (true) {
            str_starts_with($link, '//') => "https:{$link}",
            str_contains($link, '://') => $link,
            str_starts_with($link, '/') => $site.$link,
            default => "{$site}/{$link}",
        };
    }
}
