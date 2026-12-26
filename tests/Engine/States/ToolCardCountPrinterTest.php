<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Console\ToolCardCountPrinter;
use App\Engine\States\Enums\ToolCardOutcome;
use App\Engine\States\ToolCardCounter;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ToolCardCountPrinter::class)]
final class ToolCardCountPrinterTest extends EngineTestCase
{
    public function test_the_counts_are_printed(): void
    {
        $counter = $this->app->make(ToolCardCounter::class);

        $counter->count(ToolCardOutcome::Same);
        $counter->count(ToolCardOutcome::Same);
        $counter->count(ToolCardOutcome::NotReady);

        $this->artisan('journal:show-tool-cards')
            ->expectsTable(
                [
                    __('core.engine.states.console.tool_card_count_printer.outcome'),
                    __('core.engine.states.console.tool_card_count_printer.tools'),
                ],
                [
                    [__('core.engine.states.console.tool_card_count_printer.same'), 2],
                    [__('core.engine.states.console.tool_card_count_printer.different'), 0],
                    [__('core.engine.states.console.tool_card_count_printer.left_to_states'), 0],
                    [__('core.engine.states.console.tool_card_count_printer.not_ready'), 1],
                ],
            )
            ->assertSuccessful();
    }
}
