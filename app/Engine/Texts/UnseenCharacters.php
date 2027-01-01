<?php

declare(strict_types=1);

namespace App\Engine\Texts;

/**
 * The characters nobody sees, or that turn the direction of the words.
 */
final class UnseenCharacters
{
    /**
     * A control, format, private-use or filler character. A variation selector stays after a symbol.
     */
    public const string PATTERN = '/'.self::ALWAYS.'|(?<![\p{So}0-9#*])[\x{FE0E}\x{FE0F}]/u';

    /**
     * The same, but a joiner stays within an emoji and between letters of a script that needs it, and a variation
     * selector after a digit only in a keycap.
     */
    public const string IN_PROSE = '/(?!(?:'.self::IN_EMOJI.'|'.self::IN_WORD.'))[\x{200C}\x{200D}]'
        .'|(?![\x{200C}\x{200D}\x{FE0E}\x{FE0F}])(?:'.self::ALWAYS.'|\p{DI})'
        .'|(?<![\p{ExtPict}0-9#*])[\x{FE0E}\x{FE0F}]'
        .'|(?<=[0-9#*])(?:\x{FE0E}|\x{FE0F}(?!\x{20E3}))/u';

    /**
     * A space of any other width than the plain one.
     */
    public const string OTHER_SPACES = '/(?! )\p{Zs}/u';

    private const string ALWAYS = '[\x{00}-\x{08}\x{0B}\x{0C}\x{0E}-\x{1F}\x{7F}-\x{9F}\p{Cf}\p{Co}\p{Zl}\p{Zp}\x{034F}'
        .'\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2800}\x{3164}\x{FFA0}\x{FE00}-\x{FE0D}\x{E0100}-\x{E01EF}'
        .'\x{16FE4}\x{1D159}\x{2D7F}\x{1107F}]';

    private const string IN_EMOJI = '(?<=[\p{ExtPict}\x{1F3FB}-\x{1F3FF}]|\p{ExtPict}\x{FE0F})\x{200D}'
        .'(?=\p{ExtPict})';

    private const string IN_WORD = '(?<=[\p{L}\p{M}])(?<='.self::JOINING.')[\x{200C}\x{200D}]'
        .'(?=[\p{L}\p{M}])(?='.self::JOINING.')';

    /**
     * The scripts that write words with a joiner.
     */
    private const string JOINING = '[\p{Arabic}\p{Syriac}\p{Thaana}\p{Nko}\p{Mongolian}\p{Devanagari}\p{Bengali}'
        .'\p{Gurmukhi}\p{Gujarati}\p{Oriya}\p{Tamil}\p{Telugu}\p{Kannada}\p{Malayalam}\p{Sinhala}\p{Myanmar}\p{Khmer}'
        .'\p{Tibetan}]';
}
