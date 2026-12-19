<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

/**
 * What one walk of a tour came to: the screens it passed with the moves taken there, how the script ended and what it
 * wrote and left.
 */
final readonly class TourWalk
{
    /**
     * @param  list<ScreenVisit>  $visits
     * @param  int|null  $exitCode
     * @param  string  $output
     * @param  string  $shownAtEnd
     * @param  string|null  $problem
     * @param  list<string>  $leftovers
     */
    public function __construct(
        public array $visits,
        public int|null $exitCode,
        public string $output,
        public string $shownAtEnd,
        public string|null $problem,
        public array $leftovers,
    ) {}

    /**
     * The lines of everything the script wrote that hold the pattern, such as a shell's error.
     *
     * @param  string  $pattern
     * @return list<string>
     */
    public function outputLinesMatching(string $pattern): array
    {
        $lines = preg_split('/[\r\n]+/', $this->output) ?: [];

        return array_values(preg_grep($pattern, $lines) ?: []);
    }

    /**
     * The walk as it stands in a failure: the screens with their moves, the end and what was shown.
     */
    public function report(): string
    {
        $visits = implode("\n  ", array_map(self::nameOf(...), $this->visits));
        $exit = $this->exitCode ?? 'none';
        $problem = $this->problem ?? 'none';

        return "Screens:\n  {$visits}\nExit: {$exit}\nProblem: {$problem}\nShown at the end:\n{$this->shownAtEnd}";
    }

    /**
     * The name of a visit.
     */
    private static function nameOf(ScreenVisit $visit): string
    {
        return $visit->name();
    }
}
