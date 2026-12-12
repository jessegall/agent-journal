<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DomainCommands;

use Tests\Fixtures\RefactorTools\DomainCommands\Commands\StockShelf\StockShelfCommand;

final class ShelvesDomain
{
    public function commands(): array
    {
        return [
            StockShelfCommand::class,
        ];
    }
}
