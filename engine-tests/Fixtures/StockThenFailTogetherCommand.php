<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Command;

/**
 * Stocks a box, then fails, in one transaction.
 */
final readonly class StockThenFailTogetherCommand extends Command
{
}
