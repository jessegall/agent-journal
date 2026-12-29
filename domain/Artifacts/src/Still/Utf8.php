<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * The characters of UTF-8 text with PHP alone, as the container has no extension for text.
 */
final readonly class Utf8
{
    /**
     * @param  string  $text
     * @return list<string>
     */
    public static function characters(string $text): array
    {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);

        if (is_array($characters)) {
            return $characters;
        }

        return [];
    }

    /**
     * The character of a number of Unicode that is one.
     */
    public static function character(int $number): string
    {
        return match (true) {
            $number < 0x80 => chr($number & 0x7F),
            $number < 0x800 => chr((0xC0 | $number >> 6) & 0xFF).chr(0x80 | $number & 0x3F),
            $number < 0x10000 => chr(0xE0 | $number >> 12).chr(0x80 | $number >> 6 & 0x3F).chr(0x80 | $number & 0x3F),
            default => chr((0xF0 | $number >> 18) & 0xFF).chr(0x80 | $number >> 12 & 0x3F)
                .chr(0x80 | $number >> 6 & 0x3F).chr(0x80 | $number & 0x3F),
        };
    }

    /**
     * The number of Unicode of the one character.
     */
    public static function number(string $character): int
    {
        $bytes = array_values((array) unpack('C*', $character));

        $first = [
            1 => 0x7F,
            2 => 0x1F,
            3 => 0x0F,
            4 => 0x07,
        ][count($bytes)];

        return array_reduce(
            array_slice($bytes, 1),
            static fn (int $number, int $byte): int => $number << 6 | $byte & 0x3F,
            $bytes[0] & $first,
        );
    }

    /**
     * The start of the text within so many bytes, ending on a whole character.
     */
    public static function start(string $text, int $bytes): string
    {
        $start = [];
        $held = 0;

        foreach (self::characters($text) as $character) {
            $held += strlen($character);

            if ($held > $bytes) {
                break;
            }

            $start[] = $character;
        }

        return implode($start);
    }
}
