<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;

/**
 * Makes a box, then fails.
 *
 * @extends Command<never>
 */
final readonly class FailAfterStockingCommand extends Command
{
    public function __construct() {}
}
