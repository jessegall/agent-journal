<?php

declare(strict_types=1);

namespace App\Engine\Shell\Console;

use App\Engine\Shell\Comparing\ReadingCounter;
use App\Engine\Shell\Enums\ReadingCount;
use Illuminate\Console\Command;
use Override;

/**
 * Prints how many commands PHP and the program for hooks both read, and how long each of the two took. It only reads.
 */
final class ReadingCountPrinter extends Command
{
    /**
     * The start of the texts of the command.
     */
    private const string TEXTS = 'core.engine.shell.console.reading_count_printer.';

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:show-shell-readings';

    /**
     * Describes the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__(self::TEXTS.'description'));
    }

    /**
     * Prints the counts, and the average time a command took each of the two.
     */
    public function handle(ReadingCounter $counter): int
    {
        $compared = $counter->valueOf(ReadingCount::Compared);
        $php = $counter->valueOf(ReadingCount::PhpMicroseconds) / max(1, $compared);
        $program = $counter->valueOf(ReadingCount::ProgramMicroseconds) / max(1, $compared);

        $this->table(
            [__(self::TEXTS.'count'), __(self::TEXTS.'value')],
            [
                [__(self::TEXTS.'compared'), $compared],
                [__(self::TEXTS.'different'), $counter->valueOf(ReadingCount::Different)],
                [__(self::TEXTS.'php'), round($php)],
                [__(self::TEXTS.'program'), round($program)],
            ],
        );

        return self::SUCCESS;
    }
}
