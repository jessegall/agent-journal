<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The part of the images a build works on: a program of those its step compiles, or a step of a stage of an image.
 */
final class BuildPart extends JournalDto
{
    /**
     * The header of a step the build numbers: its id, stage, number, count and command.
     */
    private const string HEADER = '/^#(\d+) \[([^\]]+) (\d+)\/(\d+)\] (.*)$/';

    /**
     * The line that ends a step.
     */
    private const string END = '/^#(\d+) (?:DONE|CACHED|ERROR|CANCELED)\b/';

    /**
     * A line a step printed, with the package cargo began to compile when it names one.
     */
    private const string OUTPUT = '/^#(\d+) (?:[\d.]+\s+Compiling ([\w-]+) v)?/';

    public function __construct(
        public readonly string $stage,
        public readonly int $number,
        public readonly int $count,
        public readonly bool $isProgram,
    ) {}

    /**
     * The part the build works on as its log stands: the programs of a step that compiles them, else the step that
     * printed last; none when no numbered step runs.
     *
     * @param  string  $log
     * @return Option<self>
     */
    public static function ofLog(string $log): Option
    {
        $running = self::runningSteps(explode("\n", $log));
        $compiling = array_filter($running, static fn (ImageBuildStep $step): bool => $step->isCompiling());
        $steps = $compiling === [] ? $running : $compiling;
        $last = array_key_last($steps);

        if ($last === null) {
            return new None();
        }

        return new Some($steps[$last]->part());
    }

    /**
     * The steps still running by their ids, the one that printed last at the end.
     *
     * @param  list<string>  $lines
     * @return array<array-key, ImageBuildStep>
     */
    private static function runningSteps(array $lines): array
    {
        $running = [];
        $seen = [];

        foreach ($lines as $line) {
            if (preg_match(self::HEADER, $line, $header) === 1) {
                [, $id, $stage, $number, $count, $command] = $header;

                preg_match_all('/--package[ =]([\w-]+)/', $command, $packages);

                // The build writes a header again when it goes back to a step, which keeps what it compiled.
                if (isset($seen[$id]) && $seen[$id]->command === $command) {
                    $step = $seen[$id];
                } else {
                    $step = new ImageBuildStep($stage, (int) $number, (int) $count, $command, $packages[1]);
                }

                unset($running[$id]);

                $running[$id] = $seen[$id] = $step;
            } elseif (preg_match(self::END, $line, $end) === 1) {
                unset($running[$end[1]], $seen[$end[1]]);
            } elseif (preg_match(self::OUTPUT, $line, $output) === 1 && isset($running[$output[1]])) {
                $id = $output[1];
                $current = $running[$id];
                $compiled = Option::fromArraysValue($output, 2)->map($current->compiling(...));
                $step = $compiled->getOrElse($current);

                unset($running[$id]);

                $running[$id] = $seen[$id] = $step;
            }
        }

        return $running;
    }
}
