<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

/**
 * Names where a release comes from in few words: the host and path of an address, without what could be a login, or the
 * name of a folder or package as it is.
 */
final readonly class SourcePlace
{
    /**
     * The place of the location, as plain text.
     */
    public static function of(string $location): string
    {
        $host = parse_url($location, PHP_URL_HOST);

        if (! is_string($host)) {
            return $location;
        }

        return $host.rtrim((string) parse_url($location, PHP_URL_PATH), '/');
    }

    /**
     * The host of an address alone, or the location as it is when it is none.
     */
    public static function hostOf(string $location): string
    {
        $host = parse_url($location, PHP_URL_HOST);

        if (is_string($host)) {
            return $host;
        }

        return $location;
    }
}
