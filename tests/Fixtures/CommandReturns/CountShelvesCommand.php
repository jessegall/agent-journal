<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandReturns;

use App\Engine\Bus\Command;

/**
 * Counts the shelves.
 *
 * @extends Command<int>
 */
final readonly class CountShelvesCommand extends Command {}
