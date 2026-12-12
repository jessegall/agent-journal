<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;

/**
 * Makes a box, then fails.
 */
final readonly class FailAfterStockingCommand extends Command
{
    public function __construct() {}
}
