<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

/**
 * Which browsers may be offered Play: those of which the journal knows that they close every connection of a page.
 */
final readonly class PlayBrowser
{
    /**
     * The lowest version of Chromium the ways out were walked in.
     */
    private const int FIRST_VERSION = 153;

    private const string CHROMIUM = '/"Chromium";v="(\d{1,5})"/';

    /**
     * Whether the brands the browser names in `Sec-CH-UA` hold a Chromium new enough; a browser that names none does not.
     */
    public function mayPlay(string $brands): bool
    {
        return preg_match(self::CHROMIUM, $brands, $found) === 1 && (int) $found[1] >= self::FIRST_VERSION;
    }
}
