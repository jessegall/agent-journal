<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * The end of what a program printed, as plain text of at most a number of lines and bytes, with how much before it was
 * left out.
 */
final class BoundedProgramOutput extends JournalDto
{
    /**
     * The line limit.
     */
    private const int LINE_LIMIT = 100;

    /**
     * The byte limit.
     */
    private const int BYTE_LIMIT = 16 * 1024;

    public function __construct(
        public readonly string $tail,
        public readonly int $droppedBytes,
        public readonly int $droppedLines,
    ) {}

    /**
     * The end of the printed text that fits, within the bytes that are left for it.
     */
    public static function endOf(string $printed, int $bytesLeft): self
    {
        $text = rtrim(self::plainText($printed));
        $lines = explode("\n", $text);
        $lastLines = implode("\n", array_slice($lines, -self::LINE_LIMIT));
        $tail = self::lastBytes($lastLines, min(self::BYTE_LIMIT, $bytesLeft));

        return new self($tail, strlen($text) - strlen($tail), substr_count($text, "\n") - substr_count($tail, "\n"));
    }

    /**
     * The text without colours and other control characters, and without bytes that are no text.
     */
    private static function plainText(string $printed): string
    {
        $scrubbed = mb_scrub($printed, 'UTF-8');
        $uncoloured = preg_replace('/\e\[[0-9;?]*[A-Za-z]/', '', $scrubbed) ?? $scrubbed;

        return preg_replace('/[^\P{C}\n\t]/u', '', $uncoloured) ?? $uncoloured;
    }

    /**
     * The last bytes of the text, beginning at a whole character.
     */
    private static function lastBytes(string $text, int $bytes): string
    {
        $surplus = strlen($text) - $bytes;

        if ($surplus <= 0) {
            return $text;
        }

        $cut = substr($text, $surplus);

        return preg_replace('/^[\x80-\xBF]+/', '', $cut) ?? $cut;
    }
}
