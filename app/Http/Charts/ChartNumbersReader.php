<?php

declare(strict_types=1);

namespace App\Http\Charts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Http\Charts\Contracts\ChartSource;

/**
 * Reads the numbers of chart lines from the sources the enabled domains give.
 */
final readonly class ChartNumbersReader
{
    /**
     * The most lines one page asks for at once.
     */
    public const int LINE_LIMIT = 50;

    public function __construct(private Journal $journal) {}

    /**
     * The numbers of each line; a line no source reads says so.
     *
     * @param  list<string>  $lines
     * @param  Actor  $viewer
     * @return list<ChartNumbersData>
     */
    public function read(array $lines, Actor $viewer): array
    {
        $lines = array_slice(array_values(array_unique($lines)), 0, self::LINE_LIMIT);
        $sources = $this->journal->extensions()->implementing(ChartSource::class)->make();
        $read = [];

        foreach ($sources as $source) {
            $claimed = array_values(array_filter($lines, static fn (string $line): bool => str_starts_with(
                $line,
                "{$source->word()}:",
            )));

            if ($claimed === []) {
                continue;
            }

            array_push($read, ...$source->readMany($claimed, $viewer));

            $lines = array_values(array_diff($lines, $claimed));
        }

        foreach ($lines as $line) {
            $read[] = new ChartNumbersData($line, ChartStatus::Off);
        }

        return $read;
    }
}
