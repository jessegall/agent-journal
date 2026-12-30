<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The part of a process's output a reader does not have yet, told by the end of what it was given before.
 */
final readonly class UnreadOutput
{
    /**
     * How many characters of the end of the output are kept to find it again.
     */
    private const int END_CHARACTERS = 500;

    /**
     * @param  string  $printed
     * @param  list<string>  $lines  the lines that are new to the reader
     * @param  Option<int>  $hadCount  how many lines the reader was given before; none when it gets them as new
     */
    private function __construct(private string $printed, public array $lines, public Option $hadCount = new None()) {}

    /**
     * What of the output is new beside the mark of an earlier reading; all of it without a mark that is found in it.
     *
     * @param  string  $printed
     * @param  Option<string>  $mark
     * @return self
     */
    public static function of(string $printed, Option $mark = new None()): self
    {
        foreach ($mark as $kept) {
            $reading = json_decode($kept, true);
            $place = strpos($printed, (string) ($reading['end'] ?? null));

            if ($place !== false) {
                $after = substr($printed, $place + strlen($reading['end']));

                return new self($printed, self::linesOf(self::fromLineStart($printed, $after)), new Some($reading['had']));
            }
        }

        return new self($printed, self::linesOf($printed), new None());
    }

    /**
     * The mark of having been given the output to its end, with this many more lines.
     */
    public function markAfter(int $givenCount): string
    {
        return json_encode([
            'had' => $this->hadCount->getOrElse(0) + $givenCount,
            'end' => mb_substr($this->printed, -self::END_CHARACTERS),
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * The new text from the start of its line, when the last line read has grown since.
     */
    private static function fromLineStart(string $printed, string $after): string
    {
        if (Option::fromValue($after)->isEmpty() || str_starts_with($after, "\n")) {
            return ltrim($after, "\n");
        }

        $before = substr($printed, 0, -strlen($after));
        $lineStart = strrpos($before, "\n");

        $start = $lineStart === false ? 0 : $lineStart + 1;

        return substr($printed, $start);
    }

    /**
     * @param  string  $text
     * @return list<string>
     */
    private static function linesOf(string $text): array
    {
        return self::linesOfText($text);
    }

    /**
     * The lines of the text, none when it is empty.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function linesOfText(string $text): array
    {
        if (Option::fromValue($text)->isEmpty()) {
            return [];
        }

        return explode("\n", $text);
    }
}
