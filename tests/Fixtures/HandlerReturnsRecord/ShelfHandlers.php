<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerReturnsRecord;

use App\Engine\Bus\CommandHandler;

final readonly class StockShelfHandler extends CommandHandler
{
    public function handle(StockShelfCommand $command): string
    {
        $shelf = Shelf::create($command->label);

        return $shelf->id;
    }
}

final readonly class LabelShelfHandler extends CommandHandler
{
    public function handle(LabelShelfCommand $command, Shelf $shelf): string
    {
        return $shelf->getKey();
    }
}

final readonly class EmptyShelfHandler extends CommandHandler
{
    public function handle(EmptyShelfCommand $command, Shelf $shelf): Shelf
    {
        return $shelf;
    }
}

final readonly class ShelfLabels
{
    public function idOf(Shelf $shelf): string
    {
        return $shelf->id;
    }
}
