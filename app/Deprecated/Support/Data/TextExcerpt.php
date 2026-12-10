<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Data;

use App\Deprecated\Support\Exceptions\TextLineTooLong;
use App\Deprecated\Support\MarkdownText;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The lines a read returns, the range they come from, and the line the next part starts at when the read was cut
 * at its bound.
 *
 * @deprecated
 */
#[TypeScript]
final class TextExcerpt extends Data
{
    public const int LINES = 200;

    public const int BYTES = 16_384;

    public function __construct(
        public readonly string $text,
        public readonly int $firstLine,
        public readonly int $lastLine,
        public readonly int|null $nextLine = null,
    ) {}

    /**
     * The part as safe HTML, each block marked with its line in the whole text.
     */
    public function toSafeHtml(): string
    {
        return MarkdownText::body($this->text)->toSafeHtml($this->firstLine);
    }

    /**
     * @param  array<int, string>  $numbered
     */
    public static function bounded(array $numbered, int $first, int $last, bool $isWholeText): self
    {
        $taken = [];
        $bytes = 0;

        foreach ($numbered as $number => $line) {
            if (self::isFull($taken, $bytes, $line, $isWholeText)) {
                return self::cutBefore($taken, $first, $number);
            }

            $taken[] = $line;
            $bytes += strlen($line) + 1;
        }

        return new self(implode("\n", $taken), $first, $last);
    }

    /**
     * Whether the line would take a bounded excerpt past its most lines or bytes.
     *
     * @param  list<string>  $taken
     */
    private static function isFull(array $taken, int $bytes, string $line, bool $isWholeText): bool
    {
        return ! $isWholeText && (count($taken) >= self::LINES || $bytes + strlen($line) + 1 > self::BYTES);
    }

    /**
     * The lines taken so far, ending before the line that did not fit; refused when not even the first line fits.
     *
     * @param  list<string>  $taken
     *
     * @throws TextLineTooLong
     */
    private static function cutBefore(array $taken, int $first, int $number): self
    {
        if ($taken === []) {
            throw TextLineTooLong::at($number, self::BYTES);
        }

        return new self(implode("\n", $taken), $first, $number - 1, $number);
    }
}
