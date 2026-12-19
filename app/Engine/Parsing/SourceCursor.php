<?php

declare(strict_types=1);

namespace App\Engine\Parsing;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Travels through a range of a source text, one character at a time.
 */
abstract class SourceCursor
{
    /**
     * The newline.
     */
    public const string NEWLINE = "\n";

    private int $position;

    private readonly int $end;

    /**
     * @param  string  $source
     * @param  int  $start
     * @param  Option<int>  $end
     */
    public function __construct(public readonly string $source, int $start = 0, Option $end = new None())
    {
        $this->position = $start;
        $this->end = $end->getOrCall(static fn () => strlen($source));
    }

    /**
     * The offset of the cursor in the source.
     */
    final public function position(): int
    {
        return $this->position;
    }

    /**
     * Whether the cursor is at the end of the range.
     */
    final public function isAtEnd(): bool
    {
        return $this->position >= $this->end;
    }

    /**
     * The character at the cursor, or the one so many after it; none past the end.
     *
     * @param  int  $ahead
     * @return Option<string>
     */
    final public function peek(int $ahead = 0): Option
    {
        $offset = $this->position + $ahead;

        if ($this->isPastEnd($offset)) {
            return new None();
        }

        return new Some($this->source[$offset]);
    }

    /**
     * Whether the character at the cursor, or the one so many after it, is this one; never past the end.
     */
    final public function isAt(string $character, int $ahead = 0): bool
    {
        return $this->peek($ahead)->isSameAs(new Some($character));
    }

    /**
     * Whether the character at the cursor, or the one so many after it, is one of these; never past the end.
     */
    final public function isAtOneOf(string $characters, int $ahead = 0): bool
    {
        return $this->peek($ahead)->filter(str_contains($characters, ?))->isDefined();
    }

    /**
     * Whether the source at the cursor starts with these characters.
     */
    final public function startsWith(string $text): bool
    {
        $length = strlen($text);
        $fitsInRange = $this->position + $length <= $this->end;

        return $fitsInRange && substr_compare($this->source, $text, $this->position, $length) === 0;
    }

    /**
     * The source from the cursor to the end of the range.
     */
    final public function rest(): string
    {
        return substr($this->source, $this->position, $this->end - $this->position);
    }

    /**
     * The offset of the end of the line the cursor is on: its newline, or the end of the range.
     */
    final public function lineEnd(): int
    {
        $newline = strpos($this->source, self::NEWLINE, $this->position);

        if ($this->isOutsideRange($newline)) {
            return $this->end;
        }

        return $newline;
    }

    /**
     * Moves the cursor on by so many characters.
     */
    final public function advance(int $count = 1): void
    {
        $this->position = min($this->position + $count, $this->end);
    }

    /**
     * Moves the cursor to an offset of the source.
     */
    final public function moveTo(int $position): void
    {
        $this->position = min($position, $this->end);
    }

    /**
     * Moves the cursor past every character that is not one of these.
     */
    final public function skipUntilAny(string $stops): void
    {
        while (! $this->isAtEnd() && ! $this->isAtOneOf($stops)) {
            $this->advance();
        }
    }

    /**
     * The span from an offset up to the cursor.
     */
    final public function spanFrom(int $start): SourceSpan
    {
        return new SourceSpan($start, $this->position);
    }

    /**
     * Whether the offset lies at or past the end of the range.
     */
    private function isPastEnd(int $offset): bool
    {
        return $offset >= $this->end;
    }

    /**
     * Whether no newline was found inside the range.
     *
     * @param  int|false  $newline
     *
     * @phpstan-assert-if-false !=false $newline
     *
     * @return bool
     */
    private function isOutsideRange(int|false $newline): bool
    {
        return $newline === false || $newline > $this->end;
    }
}
