<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\SerializesCommands;
use Override;

/**
 * Stocks a box while no other command of the box lock runs.
 */
final readonly class StockBoxAloneCommand extends Command implements SerializesCommands
{
    public function __construct(
        public string $label,
    ) {}

    #[Override]
    public static function lockName(): string
    {
        return 'engine.boxes';
    }
}
