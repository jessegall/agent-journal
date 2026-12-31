<?php

declare(strict_types=1);

namespace App\Http\Charts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Writes a text for a reader who gets no live numbers: each chart line replaced by the table it reads now.
 */
final readonly class FrozenChartWriter
{
    /**
     * A chart block whose only line after the title names where its numbers stand.
     */
    private const string BLOCK = '/^(```chart[^\n]*\n(?:[^\n]*\n){0,2}?)(\w+:[ \t]*\w+:[0-9a-z]{26}[^\n]*)(\n```)/mi';

    public function __construct(private ChartNumbersReader $numbers) {}

    /**
     * The text with the numbers of the moment, read as the viewer.
     */
    public function textOf(string $text, Actor $viewer): string
    {
        if (preg_match_all(self::BLOCK, $text, $found) === 0) {
            return $text;
        }

        $tables = [];

        foreach ($this->numbers->read($found[2], $viewer) as $reading) {
            $tables[$reading->source] = $reading->table->getOrElse(__('core.charts.unavailable'));
        }

        return (string) preg_replace_callback(
            self::BLOCK,
            static fn (array $block): string => $block[1].($tables[$block[2]] ?? $block[2]).$block[3],
            $text,
        );
    }
}
