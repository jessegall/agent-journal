<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;

/**
 * Makes a box and yields a second box's command to follow.
 *
 * @extends Command<BoxResource>
 */
final readonly class StockTwoBoxesCommand extends Command {}
