<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

use App\Engine\Parsing\SourceCursor;
use App\Engine\Parsing\SourceSpan;

/**
 * The text of a script, with the lines and columns its offsets stand at.
 */
final readonly class ScriptSource
{
    public function __construct(public string $text) {}

    /**
     * The line, the column and the length in characters of a span.
     */
    public function positionOf(SourceSpan $span): SourcePositionData
    {
        $before = substr($this->text, 0, $span->start);
        $line = substr_count($before, SourceCursor::NEWLINE) + 1;
        $sameLine = strrchr(SourceCursor::NEWLINE.$before, SourceCursor::NEWLINE);
        $column = mb_strlen((string) $sameLine);
        $length = mb_strlen($span->slice($this->text));

        return SourcePositionData::at($line, $column, $length);
    }

    /**
     * What is written from the offset to the end of its line.
     */
    public function restOfLine(int $offset): string
    {
        $cursor = new ScriptCursor($this->text, $offset);
        $rest = new SourceSpan($offset, $cursor->lineEnd());

        return trim($rest->slice($this->text));
    }
}
