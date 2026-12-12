<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DomainCommands;

use Tests\Fixtures\RefactorTools\DomainCommands\Commands\StockShelf\StockShelfHandler;

final class ShelvesDomain
{
    public function handlers(): array
    {
        return [
            StockShelfHandler::class,
        ];
    }
}
