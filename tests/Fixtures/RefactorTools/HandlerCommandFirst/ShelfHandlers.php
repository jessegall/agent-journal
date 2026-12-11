<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerCommandFirst;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(StockShelfCommand::class)]
final readonly class StockShelfHandler extends CommandHandler
{
    public function handle(Shelf $shelf, StockShelfCommand $command): void {}
}

#[Handles(LabelShelfCommand::class)]
final readonly class LabelShelfHandler extends CommandHandler
{
    public function handle(LabelShelfCommand $command, Shelf $shelf): void {}
}

#[Handles(EmptyShelfCommand::class)]
final readonly class EmptyShelfHandler extends CommandHandler
{
    public function handle(Shelf $shelf): void {}
}
