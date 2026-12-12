<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Command;

/**
 * Makes a box and yields a second box's command to follow.
 */
final readonly class StockTwoBoxesCommand extends Command
{
}
