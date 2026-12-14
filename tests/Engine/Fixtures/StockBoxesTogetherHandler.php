<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(StockBoxesTogetherCommand::class)]
final readonly class StockBoxesTogetherHandler extends CommandHandler
{
    /**
     * The label of the box stocked after the one with the label.
     */
    public static function labelAfter(string $label): string
    {
        return "After {$label}";
    }

    /**
     * Stocks the two boxes in this command's transaction and gives back the second.
     *
     * @param  StockBoxesTogetherCommand  $command
     * @return Generator<int, AtomicCommandBatch, BoxResource, BoxResource>
     */
    public function handle(StockBoxesTogetherCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf());
    }

    /**
     * Stocks a first box, then a second one named after the first's answer.
     *
     * @return Generator<int, StockBoxCommand, BoxResource, void>
     */
    private static function stepsOf(): Generator
    {
        $first = yield new StockBoxCommand('First');
        yield new StockBoxCommand(self::labelAfter($first->label));
    }
}
