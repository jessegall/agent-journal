<?php

declare(strict_types=1);

namespace Tests\Engine\ShellComparing;

use App\Engine\Shell\Comparing\LineReadingWriter;
use App\Engine\Shell\Comparing\ReadingCounter;
use App\Engine\Shell\Console\ReadingCountPrinter;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ReadingCountPrinter::class)]
final class ReadingCountPrinterTest extends EngineTestCase
{
    public function test_the_counts_are_printed(): void
    {
        $writer = $this->app->make(LineReadingWriter::class);
        $reading = $writer->readingOf($writer->questionOf('cat a', ShellDialect::Bash));
        $counter = $this->app->make(ReadingCounter::class);

        $counter->countCompared($reading, $reading, isDifferent: true);
        $counter->countCompared($reading, $reading, isDifferent: false);

        $this->artisan('journal:show-shell-readings')
            ->expectsTable(
                [
                    __('core.engine.shell.console.reading_count_printer.count'),
                    __('core.engine.shell.console.reading_count_printer.value'),
                ],
                [
                    [__('core.engine.shell.console.reading_count_printer.compared'), 2],
                    [__('core.engine.shell.console.reading_count_printer.different'), 1],
                    [__('core.engine.shell.console.reading_count_printer.php'), round($reading->microseconds)],
                    [__('core.engine.shell.console.reading_count_printer.program'), round($reading->microseconds)],
                ],
            )
            ->assertSuccessful();
    }
}
