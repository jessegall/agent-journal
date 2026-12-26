<?php

declare(strict_types=1);

namespace App\Engine\States\Console;

use App\Engine\States\Enums\ToolCardOutcome;
use App\Engine\States\ToolCardCounter;
use Illuminate\Console\Command;
use Override;

/**
 * Prints how often the card of an agent gave the response of its states. It only reads.
 */
final class ToolCardCountPrinter extends Command
{
    /**
     * The start of the texts of the command.
     */
    private const string TEXTS = 'core.engine.states.console.tool_card_count_printer.';

    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:show-tool-cards';

    /**
     * Describes the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__(self::TEXTS.'description'));
    }

    /**
     * Prints a line for each way a tool can end.
     */
    public function handle(ToolCardCounter $counter): int
    {
        $counts = array_map(static fn (ToolCardOutcome $outcome): array => [
            __(self::TEXTS.$outcome->value),
            $counter->countOf($outcome),
        ], ToolCardOutcome::cases());

        $this->table([__(self::TEXTS.'outcome'), __(self::TEXTS.'tools')], $counts);

        return self::SUCCESS;
    }
}
