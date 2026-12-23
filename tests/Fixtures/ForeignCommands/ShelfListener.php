<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Domain\Shelves;

use Tests\Fixtures\ForeignCommands\Domain\Books\LendBookCommand;

final class ShelfListener
{
    public function handle(): array
    {
        return [
            new LendBookCommand('1'),
            LendBookCommand::ofBook('1'),
            LendBookCommand::class,
            new ClearShelfCommand('1'),
        ];
    }
}
