<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

/**
 * The screen a terminal of a fixed size shows after the bytes a program wrote to it: cursor moves, erasing and the
 * alternate screen are followed, colours are left out.
 */
final class TerminalEmulator
{
    /**
     * The escape.
     */
    private const string ESCAPE = "\e";

    /**
     * The character in each cell, by line and column.
     *
     * @var array<int, array<int, string>>
     */
    private array $cells;

    private int $line = 0;

    private int $column = 0;

    private string $pending = '';

    public function __construct(private readonly int $width, private readonly int $height)
    {
        $this->cells = $this->emptyCells();
    }

    /**
     * Follows the bytes the program wrote, keeping an escape sequence cut off at the end for the next write.
     */
    public function write(string $bytes): void
    {
        $text = $this->pending.$bytes;

        $this->pending = '';

        $characters = mb_str_split($text);
        $count = count($characters);

        for ($at = 0; $at < $count; $at++) {
            $character = $characters[$at];

            if ($character !== self::ESCAPE) {
                $this->followCharacter($character);

                continue;
            }

            $end = $this->sequenceEnd($characters, $at);

            if ($end === null) {
                $this->pending = implode('', array_slice($characters, $at));

                return;
            }

            $sequence = implode('', array_slice($characters, $at + 1, $end - $at));

            $this->followSequence($sequence);

            $at = $end;
        }
    }

    /**
     * The screen's lines, each without the spaces at its end.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        return array_values(array_map(self::textOf(...), $this->cells));
    }

    /**
     * The screen's lines that hold text, in order.
     *
     * @return list<string>
     */
    public function filledLines(): array
    {
        return array_values(array_filter($this->lines(), self::isFilled(...)));
    }

    /**
     * The whole screen as text, one row a line.
     */
    public function text(): string
    {
        return implode("\n", $this->lines());
    }

    /**
     * The text of a line of cells without the spaces at its end.
     *
     * @param  array<int, string>  $cells
     * @return string
     */
    private static function textOf(array $cells): string
    {
        return rtrim(implode('', $cells));
    }

    /**
     * Whether a line holds text.
     */
    private static function isFilled(string $line): bool
    {
        return trim($line) !== '';
    }

    /**
     * The place of the last character of the escape sequence that starts at the escape; null while it is cut off.
     *
     * @param  list<string>  $characters
     * @param  int  $start
     * @return int|null
     */
    private function sequenceEnd(array $characters, int $start): int|null
    {
        $count = count($characters);
        $next = $characters[$start + 1] ?? null;

        if ($next === null) {
            return null;
        }

        if ($next !== '[') {
            return $start + 1;
        }

        for ($at = $start + 2; $at < $count; $at++) {
            if (preg_match('/[\x40-\x7e]/', $characters[$at]) === 1) {
                return $at;
            }
        }

        return null;
    }

    /**
     * Follows one escape sequence, given without its escape.
     */
    private function followSequence(string $sequence): void
    {
        if (! str_starts_with($sequence, '[')) {
            return;
        }

        $command = substr($sequence, -1);
        $parameters = substr($sequence, 1, -1);

        if (str_starts_with($parameters, '?')) {
            $this->followPrivateMode($parameters, $command);

            return;
        }

        $numbers = array_map(intval(...), explode(';', $parameters));
        $first = max($numbers[0], 1);
        $second = max($numbers[1] ?? 1, 1);

        match ($command) {
            'H', 'f' => $this->moveTo($first - 1, $second - 1),
            'G' => $this->moveTo($this->line, $first - 1),
            'A' => $this->moveTo($this->line - $first, $this->column),
            'B' => $this->moveTo($this->line + $first, $this->column),
            'C' => $this->moveTo($this->line, $this->column + $first),
            'D' => $this->moveTo($this->line, $this->column - $first),
            'K' => $this->eraseInLine($numbers[0]),
            'J' => $this->eraseInScreen($numbers[0]),
            default => null,
        };
    }

    /**
     * Entering or leaving the alternate screen starts from an empty one; other modes do not change what shows.
     */
    private function followPrivateMode(string $parameters, string $command): void
    {
        $isScreenSwitch = $parameters === '?1049' && ($command === 'h' || $command === 'l');

        if ($isScreenSwitch) {
            $this->cells = $this->emptyCells();

            $this->moveTo(0, 0);
        }
    }

    /**
     * Writes a character at the cursor and moves it on, or follows a control character.
     */
    private function followCharacter(string $character): void
    {
        $nextTab = intdiv($this->column, 8) * 8 + 8;

        match ($character) {
            "\r" => $this->moveTo($this->line, 0),
            "\n" => $this->moveTo($this->line + 1, $this->column),
            "\x08" => $this->moveTo($this->line, $this->column - 1),
            "\t" => $this->moveTo($this->line, $nextTab),
            default => $this->put($character),
        };
    }

    /**
     * Puts a printable character at the cursor; a character past the last column goes to the next row.
     */
    private function put(string $character): void
    {
        if (ord($character[0]) < 32) {
            return;
        }

        if ($this->column >= $this->width) {
            $this->moveTo($this->line + 1, 0);
        }

        $this->cells[$this->line][$this->column] = $character;

        $this->column++;
    }

    /**
     * Moves the cursor, kept on the screen.
     */
    private function moveTo(int $line, int $column): void
    {
        $this->line = min(max($line, 0), $this->height - 1);
        $this->column = min(max($column, 0), $this->width);
    }

    /**
     * Erases the row after the cursor (0), before it (1) or whole (2).
     */
    private function eraseInLine(int $mode): void
    {
        $from = $mode === 0 ? $this->column : 0;
        $to = $mode === 1 ? $this->column : $this->width - 1;
        $last = min($to, $this->width - 1);

        for ($column = $from; $column <= $last; $column++) {
            $this->cells[$this->line][$column] = ' ';
        }
    }

    /**
     * Erases the screen after the cursor (0) or whole (2 or 3).
     */
    private function eraseInScreen(int $mode): void
    {
        if ($mode !== 0) {
            $this->cells = $this->emptyCells();

            return;
        }

        $this->eraseInLine(0);

        for ($below = $this->line + 1; $below < $this->height; $below++) {
            $this->cells[$below] = array_fill(0, $this->width, ' ');
        }
    }

    /**
     * A screen of spaces.
     *
     * @return list<list<string>>
     */
    private function emptyCells(): array
    {
        return array_fill(0, $this->height, array_fill(0, $this->width, ' '));
    }
}
