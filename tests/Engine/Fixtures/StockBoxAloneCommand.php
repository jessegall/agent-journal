<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\SerializedCommand;
use Override;

/**
 * Stocks a box while no other command of the box lock runs.
 *
 * @extends Command<BoxResource>
 */
final readonly class StockBoxAloneCommand extends Command implements SerializedCommand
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
