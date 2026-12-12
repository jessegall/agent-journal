<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AuthenticatedActors;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

final readonly class StockShelfCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Shelf::class)]
        public string $shelfId,
        public string $label,
    ) {}
}

final readonly class DustShelvesCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}

final readonly class LabelShelfCommand extends Command
{
    public function __construct(
        #[Target(Shelf::class)]
        public string $shelfId,
    ) {}
}

final class Callers
{
    public function stock(string $actorId): StockShelfCommand
    {
        return new StockShelfCommand($actorId, 'shelf', 'Fiction');
    }

    public function dust(string $actorId): DustShelvesCommand
    {
        return new DustShelvesCommand(authenticatedActorId: $actorId);
    }

    public function label(): LabelShelfCommand
    {
        return new LabelShelfCommand('shelf');
    }
}
