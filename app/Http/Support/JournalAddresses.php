<?php

declare(strict_types=1);

namespace App\Http\Support;

/**
 * The addresses a shared page must not hold: those the journal is opened at, local names and private addresses, with or
 * without a scheme.
 */
final readonly class JournalAddresses
{
    /**
     * A scheme with the signs after it, written out or as an address holds them.
     */
    private const string SCHEME = '(?:[a-z][a-z0-9+.\-]{0,30}(?:://|%3a%2f%2f)(?:[^/\s@<>"\']*@)?)';

    private const string LOCAL_NAME = 'localhost|(?:[\p{L}\p{N}\-]+\.)+(?:local|localhost|lan|internal|home\.arpa)';

    private const string PRIVATE_V4 = '(?:(?:10|127)(?:\.\d{1,3}){3}|(?:192\.168|169\.254)(?:\.\d{1,3}){2}'
        .'|172\.(?:1[6-9]|2\d|3[01])(?:\.\d{1,3}){2}|100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])(?:\.\d{1,3}){2}|0\.0\.0\.0)';

    private const string PRIVATE_V6 = '\[(?:::1|(?:f[cd][0-9a-f]{2}|fe80):[0-9a-f:.%]*)\]'
        .'|::1(?![0-9a-f:])|(?:f[cd][0-9a-f]{2}|fe80):[0-9a-f]{0,4}:[0-9a-f:]*(?:%[a-z0-9]+)?';

    /**
     * Nothing that makes it a longer name stands after it; a full stop before a port or a path belongs to it.
     */
    private const string END = '(?![\p{L}\p{N}\-]|\.[\p{L}\p{N}])(?:\.(?=[:/?#]))?';

    private const string REST = '(?::\d+)?(?:(?:[/?#]|%2f|%3f)[^\s<>()"\']*)?';

    private string $pattern;

    /**
     * @param  list<string>  $hosts  the hosts the journal is opened at
     */
    public function __construct(array $hosts)
    {
        $any = implode('|', [
            self::SCHEME.'?(?:'.implode('|', $this->patternsOf($hosts)).')',
            self::SCHEME.'(?:'.implode('|', $this->wordsAmong($hosts)).')',
            '(?:'.implode('|', $this->wordsAmong($hosts)).')(?=:\d)',
        ]);

        $this->pattern = '~(?<![\p{L}\p{N}.\-])(?:'.$any.')'.self::END.self::REST.'~iu';
    }

    /**
     * The hosts that are masked wherever they stand: those of more than one word, local names and private addresses.
     *
     * @param  list<string>  $hosts
     * @return list<string>
     */
    private function patternsOf(array $hosts): array
    {
        $named = array_filter($hosts, self::isAddress(...));
        $known = array_map(static fn (string $host): string => '(?:[\p{L}\p{N}\-]+\.)*'.preg_quote($host, '~'), $named);
        $bare = array_map(static fn (string $host): string => preg_quote(trim($host, '[]'), '~'), $named);

        return [...$known, ...$bare, self::LOCAL_NAME, self::PRIVATE_V4, self::PRIVATE_V6];
    }

    /**
     * The hosts that are one plain word, which are only an address with a scheme or a port.
     *
     * @param  list<string>  $hosts
     * @return list<string>
     */
    private function wordsAmong(array $hosts): array
    {
        $words = array_filter($hosts, self::isWord(...));

        // A word no text holds stands in for none, so the pattern stays whole.
        return [...array_map(preg_quote(?, '~'), $words), '(?!)'];
    }

    /**
     * Whether the host is one plain word.
     */
    private static function isWord(string $host): bool
    {
        return ! self::isAddress($host);
    }

    /**
     * Whether the host reads as an address by itself.
     */
    private static function isAddress(string $host): bool
    {
        return str_contains($host, '.') || str_contains($host, ':');
    }

    /**
     * The text with the word in place of every such address.
     */
    public function replacedIn(string $text, string $word): string
    {
        return (string) preg_replace($this->pattern, $word, $text);
    }

    /**
     * Whether the text holds such an address.
     */
    public function standIn(string $text): bool
    {
        return preg_match($this->pattern, $text) !== 0;
    }
}
