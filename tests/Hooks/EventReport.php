<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Tests\Hooks\Counting\WorkText;

/**
 * The report of a played recording of commands and events, beside that of an earlier version.
 */
final readonly class EventReport
{
    /**
     * @param  array<string, mixed>  $now  what play-events.php keeps of a play
     * @param  array<string, mixed>  $before  empty without an earlier play
     */
    public function __construct(private array $now, private array $before = []) {}

    /**
     * The report as a text for people, which names classes and tables alone.
     */
    public function text(): string
    {
        return implode("\n", [
            sprintf('%d steps of %s', $this->now['steps'], $this->now['recording']),
            sprintf('%d MB of memory at most', intdiv($this->now['peakMemory'], 1_000_000)),
            ...$this->failureLines(),
            ...new WorkText($this->now['work'], $this->before['work'] ?? [])->lines(),
            ...$this->heaviestLines('queries'),
            ...$this->heaviestLines('rows'),
        ])."\n";
    }

    /**
     * @return list<string>
     */
    private function failureLines(): array
    {
        $titles = [
            'refused' => 'Steps refused now',
            'refusedAsRecorded' => 'Steps refused now as when recorded',
            'gone' => 'Steps whose record is gone',
            'unplayable' => 'Steps that could not be played',
        ];
        $lines = [];

        foreach ($titles as $bucket => $title) {
            $failures = $this->now['failures'][$bucket] ?? [];

            arsort($failures);

            $lines = [...$lines, '', sprintf('%s: %d', $title, array_sum($failures))];

            foreach ($failures as $name => $times) {
                $lines[] = sprintf('  %-100s %8d', $name, $times);
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function heaviestLines(string $kind): array
    {
        $head = sprintf('  %-70s %8s %10s %10s  %s', '', 'times', 'queries', 'rows', 'table');
        $lines = ['', "The heaviest steps by {$kind}", $head];

        foreach ($this->now['heaviest'][$kind] as $step) {
            $lines[] = sprintf(
                '  %-70s %8d %10d %10d  %s',
                $step['class'],
                $step['times'],
                $step['queries'],
                $step['rows'],
                $step['table'],
            );
        }

        return $lines;
    }
}
