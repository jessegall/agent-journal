<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;

/**
 * Stocks a box and then runs a command that fails, in one transaction.
 *
 * @extends Command<null>
 */
#[Atomic]
final readonly class StockThenFailTogetherCommand extends Command {}
