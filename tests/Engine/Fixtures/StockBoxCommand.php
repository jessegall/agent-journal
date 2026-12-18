<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;

/**
 * Makes a box.
 *
 * @extends Command<BoxResource>
 */
final readonly class StockBoxCommand extends Command
{
    public function __construct(
        public string $label,
    ) {}
}
