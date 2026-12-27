<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Illuminate\Support\Str;

/**
 * The sites that may show the icon of the service at a host, as the address of its actions often has none.
 */
final readonly class ServiceSites
{
    /**
     * The words before the name of a site that say what stands at the address, and not whose it is.
     */
    private const array ROLE_WORDS = ['api', 'mcp', 'www', 'app', 'rest', 'gateway'];

    /**
     * An address of a product of Google, such as calendarmcp.googleapis.com, whose site is calendar.google.com.
     */
    private const string GOOGLE_PRODUCT = '/\A([a-z]+?)-?(?:mcp)?\.googleapis\.com\z/';

    /**
     * The products of Google whose site has another name than their address.
     */
    private const array GOOGLE_SITES = [
        'gmail' => 'mail',
        'people' => 'contacts',
    ];

    /**
     * The hosts to look at, the most likely one first.
     *
     * @param  string  $host
     * @return list<string>
     */
    public static function of(string $host): array
    {
        if (preg_match(self::GOOGLE_PRODUCT, $host, $found) === 1) {
            $name = self::GOOGLE_SITES[$found[1]] ?? $found[1];

            return ["{$name}.google.com", 'www.google.com'];
        }

        $sites = [$host, self::withoutRole($host), self::ownerOf($host)];

        return array_values(array_unique($sites));
    }

    /**
     * The host without the word for what stands there, such as sentry.dev of mcp.sentry.dev.
     */
    private static function withoutRole(string $host): string
    {
        $rest = Str::after($host, '.');
        $isRole = in_array(Str::before($host, '.'), self::ROLE_WORDS, true);

        if ($isRole && Str::contains($rest, '.')) {
            return $rest;
        }

        return $host;
    }

    /**
     * The last two names of the host, which are its owner's site for most services.
     */
    private static function ownerOf(string $host): string
    {
        $names = explode('.', $host);

        return implode('.', array_slice($names, -2));
    }
}
