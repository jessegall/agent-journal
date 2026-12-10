<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

/**
 * One chunk of a text body: at most 80 lines or 4 KiB, starting at a line and a character offset inside it. A line
 * longer than the chunk is cut between Unicode characters, never inside one, and offsets count characters.
 *
 * @deprecated
 */
final readonly class TextChunk
{
    public const int MAX_LINES = 80;

    public const int BYTE_LIMIT = 4096;

    private const string ENCODING = 'UTF-8';

    /**
     * @param  int  $lineStart  the first line, counted from 1
     * @param  int  $nextLine  the line the next chunk starts at
     * @param  int  $nextCharacter  the character offset in that line the next chunk starts at
     */
    private function __construct(
        public string $text,
        public int $lineStart,
        public int $characterStart,
        public int $nextLine,
        public int $nextCharacter,
        public bool $hasMore,
    ) {}

    /**
     * The chunk of the text from the line and character offset given.
     */
    public static function of(
        string $text,
        int $lineStart,
        int $characterStart,
        int $byteLimit = self::BYTE_LIMIT,
    ): self {
        $lines = explode("\n", $text);

        return self::sliceLines($lines, $lineStart, $characterStart, $byteLimit);
    }

    /** @param list<string> $lines */
    private static function sliceLines(array $lines, int $lineStart, int $characterStart, int $byteLimit): self
    {
        $pieces = [];
        $bytes = 0;
        $line = $lineStart;
        $character = $characterStart;

        while ($line <= count($lines) && count($pieces) < self::MAX_LINES) {
            $rest = mb_substr($lines[$line - 1], $character, null, self::ENCODING);
            $capacity = $byteLimit - $bytes - (int) ($pieces !== []);

            if (self::hasNegativeCapacity($capacity)) {
                break;
            }

            if (self::exceedsChunkCapacity($rest, $capacity)) {
                $piece = mb_strcut($rest, 0, $capacity, self::ENCODING);
                $pieces[] = $piece;

                $chunkText = implode("\n", $pieces);
                $nextCharacterIndex = $character + mb_strlen($piece, self::ENCODING);

                return new self(
                    $chunkText,
                    $lineStart,
                    $characterStart,
                    $line,
                    $nextCharacterIndex,
                    true,
                );
            }

            $pieces[] = $rest;
            $bytes += strlen($rest) + (int) (count($pieces) > 1);
            $line++;
            $character = 0;
        }

        return new self(implode("\n", $pieces), $lineStart, $characterStart, $line, 0, $line <= count($lines));
    }

    private static function hasNegativeCapacity(int $capacity): bool
    {
        return $capacity < 0;
    }

    private static function exceedsChunkCapacity(string $rest, int $capacity): bool
    {
        return strlen($rest) > $capacity;
    }
}
