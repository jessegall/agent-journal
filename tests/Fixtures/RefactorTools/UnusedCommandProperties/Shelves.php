<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\UnusedCommandProperties;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

final readonly class StockShelfCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Shelf::class)]
        public string $shelfId,
        public string $label,
    ) {}
}

#[Handles(StockShelfCommand::class)]
final readonly class StockShelfHandler extends CommandHandler
{
    public function handle(StockShelfCommand $command, Shelf $shelf): void
    {
        $shelf->stock($command->label);
    }
}

final readonly class LabelShelfCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public string $label,
    ) {}
}

#[Handles(LabelShelfCommand::class)]
final readonly class LabelShelfHandler extends CommandHandler
{
    public function handle(LabelShelfCommand $command, Actor $actor): void
    {
        Shelf::label($actor, $command->label);
    }
}

final readonly class EmptyShelfCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
    ) {}
}

#[Handles(EmptyShelfCommand::class)]
final readonly class EmptyShelfHandler extends CommandHandler
{
    public function handle(Actor $actor): void
    {
        Shelf::empty($actor);
    }
}

final readonly class DustShelvesCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
    ) {}
}

#[Handles(DustShelvesCommand::class)]
final readonly class DustShelvesHandler extends CommandHandler
{
    public function handle(): void
    {
        Shelf::dust();
    }
}

final class Callers
{
    public function stock(): StockShelfCommand
    {
        return new StockShelfCommand('actor', 'shelf', 'Fiction');
    }

    public function dust(): DustShelvesCommand
    {
        return new DustShelvesCommand(actorId: 'actor');
    }
}
