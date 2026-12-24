<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Illuminate\Support\Str;

/**
 * A name another journal gave, as this one keeps it: one short line without anything a name does not need.
 */
final class OutsideName
{
    /**
     * How long a name may be; what is longer is cut off.
     */
    private const int LENGTH = 60;

    /**
     * Line ends, control characters, those that turn the writing direction around, and brackets.
     */
    private const string LEFT_OUT = '/[\p{C}\p{Zl}\p{Zp}\[\]<>{}]+/u';

    /**
     * The name without what does not belong in it; a plain word when nothing is left.
     */
    public static function of(string $given, int $length = self::LENGTH): string
    {
        $plain = Str::squish((string) preg_replace(self::LEFT_OUT, ' ', mb_scrub($given)));
        $short = Str::of($plain)->substr(0, $length)->trim();

        if ($short->isEmpty()) {
            return __('journal-links.unnamed');
        }

        return $short->toString();
    }
}
