<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;

/**
 * Stocks a box, then fails, in one transaction.
 */
final readonly class StockThenFailTogetherCommand extends Command {}
