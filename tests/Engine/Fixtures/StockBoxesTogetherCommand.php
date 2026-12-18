<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;

/**
 * Stocks two boxes in one transaction and gives back the second.
 *
 * @extends Command<BoxResource>
 */
#[Atomic]
final readonly class StockBoxesTogetherCommand extends Command {}
