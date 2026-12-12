<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

/**
 * One line of a script that holds code: its number in the source, its first word and the rest.
 */
final readonly class ScriptLine
{
    public function __construct(public int $number, public string $keyword, public string $operand) {}

    /**
     * The script line with its keyword and operand read from the text.
     */
    public static function of(int $number, string $text): self
    {
        $segments = preg_split('/\s+/', $text, 2) ?: [''];
        $operand = $segments[1] ?? null;

        return new self($number, $segments[0], trim((string) $operand));
    }
}
