<?php

declare(strict_types=1);

namespace Tests\Fixtures\AuthenticatedActors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

// The fixture keeps each way round the bus.

final readonly class StockShelfCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}

final readonly class LabelShelfCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $label) {}
}

final readonly class SortShelfCommand extends Command
{
    use HasAuthenticatedActor;
}

final readonly class StockShelfHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current) {}
}

final readonly class ShelfController
{
    public function label(Actor $actor): LabelShelfCommand
    {
        return new LabelShelfCommand('Fiction')->withAuthenticatedActor($actor);
    }
}
