<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;

/**
 * Stocks a box while no other command of the box lock runs.
 *
 * @extends Command<BoxResource>
 */
#[SerializedBy(Box::class)]
final readonly class StockBoxAloneCommand extends Command
{
    public function __construct(
        public string $label,
    ) {}
}
