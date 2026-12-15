<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;

#[Handles(StockBoxesTogetherCommand::class)]
final readonly class StockBoxesTogetherHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * The label of the box stocked after the one with the label.
     */
    public static function labelAfter(string $label): string
    {
        return "After {$label}";
    }

    /**
     * Stocks a first box, then a second one named after the first, and gives back the second.
     */
    public function handle(StockBoxesTogetherCommand $command): BoxResource
    {
        $first = $this->commands->dispatch(new StockBoxCommand('First'));
        $label = self::labelAfter($first->label);

        return $this->commands->dispatch(new StockBoxCommand($label));
    }
}
