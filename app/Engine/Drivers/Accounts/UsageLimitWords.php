<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use Illuminate\Support\Str;

/**
 * Recognises the words in which a provider says that the usage of an account is used up.
 */
final readonly class UsageLimitWords
{
    /**
     * A limit of the account that was reached. The limit of a context is another one.
     */
    private const array PATTERNS = [
        '/\b(?:usage|session|weekly|monthly|daily|hourly|hour|spending|spend|rate) limit/i',
        '/\b(?:hit|reached|exceeded) your (?!context)[^.]{0,40}\b(?:limit|quota)\b/i',
        '/(?<!context )(?<!conversation )\blimit reached\b/i',
        '/\bout of (?:extra )?(?:usage|credits|tokens)\b/i',
        '/\bcredit balance\b/i',
        '/\binsufficient[_ ]quota\b/i',
    ];

    /**
     * Whether the words say so, which often name a percentage or when the usage starts again.
     */
    public static function areIn(string $words): bool
    {
        return Str::isMatch(self::PATTERNS, $words);
    }
}
