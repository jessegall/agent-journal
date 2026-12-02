<?php

declare(strict_types=1);

namespace App\Problems\Data;

use Spatie\LaravelData\Dto;

/**
 * Text a source puts in a problem, made safe to show and send: one line, no address or token-like run, cut short.
 */
final class ProblemText extends Dto
{
    /**
     * The most characters a name taken from a host or a service keeps.
     */
    public const int NAME_MAXIMUM = 80;

    private const string ADDRESS = '#[a-z][a-z0-9+.-]*://\S+#i';

    private const string TOKEN = '/\b[A-Za-z0-9_\-]{24,}\b/';

    public static function name(string $text): string
    {
        $line = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text);
        $line = (string) preg_replace([self::ADDRESS, self::TOKEN], '…', $line);

        return mb_strimwidth(trim($line), 0, self::NAME_MAXIMUM, '…');
    }
}
