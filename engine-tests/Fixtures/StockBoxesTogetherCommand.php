<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Command;

/**
 * Stocks two boxes in one transaction and gives back the second.
 */
final readonly class StockBoxesTogetherCommand extends Command
{
}
