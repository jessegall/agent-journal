<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\Option;

/**
 * Lays out code of a Vue template: moved to another depth, and a tag on one line when it fits.
 */
final readonly class SourceLayout
{
    /**
     * The width.
     */
    private const int WIDTH = 120;

    /**
     * The step.
     */
    private const string STEP = '    ';

    /**
     * The code with each line after the first moved from the one depth to the other.
     */
    public static function moved(string $code, string $from, string $to): string
    {
        $lines = explode("\n", $code);

        foreach ($lines as $position => $line) {
            if ($position === 0 || Option::fromValue(trim($line))->isEmpty()) {
                $lines[$position] = $position === 0 ? $line : trim($line);

                continue;
            }

            $spaces = strspn($line, ' ');

            $lines[$position] = $to.str_repeat(' ', max(0, $spaces - strlen($from))).ltrim($line, ' ');
        }

        return implode("\n", $lines);
    }

    /**
     * An element with its attributes and its content, on one line when it fits.
     *
     * @param  string  $tag
     * @param  list<string>  $attributes
     * @param  list<string>  $content  each element or text in it, laid out one step deeper than the indent
     * @param  string  $indent
     * @return string
     */
    public static function element(string $tag, array $attributes, array $content, string $indent): string
    {
        $isEmpty = $content === [];
        $open = implode(' ', [$tag, ...$attributes]);
        $line = $isEmpty ? "<{$open} />" : "<{$open}>".implode($content)."</{$tag}>";
        $fits = static fn (string $text): bool => ! str_contains($text, "\n") && strlen($indent.$text) <= self::WIDTH;

        if (count($content) <= 1 && $fits($line)) {
            return $line;
        }

        $inner = $indent.self::STEP;

        $opening = $fits("<{$open}>")
            ? '<'.$open
            : "<{$tag}\n{$inner}".implode("\n{$inner}", $attributes)."\n{$indent}";

        $isBroken = str_contains($opening, "\n");

        if ($isEmpty) {
            return $opening.($isBroken ? '/>' : ' />');
        }

        return $opening.">\n{$inner}".implode("\n{$inner}", $content)."\n{$indent}</{$tag}>";
    }

    /**
     * The markup with each element that holds only a slot on one line, when it fits.
     */
    public static function withSlotsInLine(string $markup): string
    {
        $joined = static function (array $match): string {
            $line = $match[2].$match[3].$match[4];

            if (strlen($match[1].$line) <= self::WIDTH) {
                return $match[1].$line;
            }

            return $match[0];
        };

        return (string) preg_replace_callback('~^( *)(<[^<>\n]+>)\n\s+(<slot[^>\n]*/>)\n\s+(</[\w.-]+>)~m', $joined, $markup);
    }

    /**
     * The indent one step deeper.
     */
    public static function deeper(string $indent): string
    {
        return $indent.self::STEP;
    }
}
