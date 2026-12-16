<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\SerializesCommands;
use Override;

/**
 * A change to the catalogue, run one at a time with every other change to it.
 */
abstract readonly class CatalogCommand extends Command implements SerializesCommands
{
    #[Override]
    public static function lockName(): string
    {
        return 'toolkits:catalog';
    }
}
