<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Console;

use App\Engine\Sessions\Hours\HookHourReader;
use App\Engine\Sessions\Hours\HookHourSum;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Override;
use Symfony\Component\Console\Input\InputOption;

/**
 * Prints how long the hooks of agents took in a stretch of hours. It only reads.
 */
final class HookHourPrinter extends Command
{
    /**
     * The options of the command: how many hours, and the hour after the last of them.
     */
    private const string HOURS = 'hours';

    private const string UNTIL = 'until';

    /**
     * What stands in place of a time when there is none.
     */
    private const string NO_TIME = '-';

    /**
     * The start of the texts of the columns.
     */
    private const string TEXTS = 'core.engine.sessions.console.hook_hour_printer.';

    /**
     * The columns in their order, each by the name of its text.
     */
    private const array COLUMNS = [
        'driver',
        'hook',
        'tool',
        'hooks',
        'refused',
        'spoken',
        'answer',
        'middle',
        'slowest',
        'largest',
        'door',
        'walk',
        'recording',
        'after',
        'line',
        'gap',
        'too_short',
        'beside',
    ];

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:show-hook-times';

    /**
     * Names the command and its options with their texts.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__(self::TEXTS.'description'))
            ->addOption(self::HOURS, mode: InputOption::VALUE_REQUIRED, description: __(self::TEXTS.'hours'), default: '1')
            ->addOption(self::UNTIL, mode: InputOption::VALUE_REQUIRED, description: __(self::TEXTS.'until'));
    }

    /**
     * Prints one line for each sort of hook, the most waited for first.
     */
    public function handle(HookHourReader $hours): int
    {
        $until = CarbonImmutable::parse($this->option(self::UNTIL) ?? 'now')->startOfHour();
        $from = $until->subHours((int) $this->option(self::HOURS));

        $this->info(__(self::TEXTS.'stretch', [
            'from' => $from->toDateTimeString(),
            'until' => $until->toDateTimeString(),
        ]));

        $heads = array_map(static fn (string $column): string => __(self::TEXTS.$column), self::COLUMNS);
        $lines = array_map(self::cellsOf(...), $hours->sumsBetween($from, $until));

        $this->table($heads, $lines);

        return self::SUCCESS;
    }

    /**
     * The middle wait at the front door, that of the slowest twentieth and the longest.
     */
    private static function doorCellOf(HookHourSum $sum): string
    {
        return implode(' / ', [
            $sum->stepAt('door', 0.5)->getOrElse(self::NO_TIME),
            $sum->stepAt('door', 0.95)->getOrElse(self::NO_TIME),
            $sum->valueOf('door_max_ms'),
        ]);
    }

    /**
     * What stands in each column for the hooks of one sort, every time in milliseconds.
     *
     * @param  HookHourSum  $sum
     * @return list<string|int>
     */
    private static function cellsOf(HookHourSum $sum): array
    {
        return [
            $sum->driver,
            $sum->hookType,
            $sum->toolType,
            $sum->valueOf('hooks'),
            $sum->valueOf('refused'),
            $sum->valueOf('spoken'),
            $sum->averageOf('replied_ms'),
            $sum->stepAt('replied', 0.5)->getOrElse(self::NO_TIME),
            $sum->stepAt('replied', 0.95)->getOrElse(self::NO_TIME),
            $sum->valueOf('replied_max_ms'),
            self::doorCellOf($sum),
            $sum->averageOf('walked_ms'),
            $sum->averageOf('recorded_ms'),
            $sum->averageOf('after_ms'),
            $sum->averageOf('line_ms', 'lines'),
            $sum->stepAt('gap', 0.5)->getOrElse(self::NO_TIME),
            "{$sum->valueOf('gaps_too_short')}/{$sum->valueOf('gaps')}",
            $sum->valueOf('beside'),
        ];
    }
}
