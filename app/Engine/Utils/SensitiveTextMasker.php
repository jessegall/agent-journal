<?php

declare(strict_types=1);

namespace App\Engine\Utils;

use Illuminate\Support\Str;

/**
 * Takes passwords, keys and tokens out of what is logged.
 */
final class SensitiveTextMasker
{
    /**
     * What stands in place of a value that is kept out.
     */
    public const string MASK = '•••';

    /**
     * The names whose values are never kept.
     */
    private const string NAME_PATTERN = '~pass(word|phrase|code)|secret|token|credential|authorization|cookie|'
        .'(api|private|access|signing).?key|(one.?time|sign.?in|login|device|recovery).?code~i';

    /**
     * What a key, a token or a login in an address looks like, wherever it stands.
     */
    private const string VALUE_PATTERN = '~(?<![A-Za-z0-9])sk-[\w-]{16,}|sk_live_\w{16,}|'
        .'gh[opusr]_\w{20,}|github_pat_\w{20,}|'
        .'Bearer\s+[^\s"\']+|'
        .'eyJ[\w-]+\.[\w-]+\.[\w-]+|(?<=://)[^/\s:@]+:[^/\s@]+(?=@)~';

    /**
     * The text with each key, token and login in it masked.
     */
    public static function mask(string $text): string
    {
        return Str::replaceMatches(self::VALUE_PATTERN, self::MASK, $text);
    }

    /**
     * The values with the sensitive ones masked, at any depth.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function maskValues(array $values): array
    {
        $masked = [];

        foreach ($values as $name => $value) {
            $masked[$name] = self::maskedValue((string) $name, $value);
        }

        return $masked;
    }

    /**
     * The value under the name; a number, a yes or no and an empty value say nothing sensitive and stay.
     */
    private static function maskedValue(string $name, mixed $value): mixed
    {
        if (is_array($value)) {
            return self::maskValues($value);
        }

        if (! is_string($value)) {
            return $value;
        }

        if (Str::isMatch(self::NAME_PATTERN, $name)) {
            return self::MASK;
        }

        return self::mask($value);
    }
}
