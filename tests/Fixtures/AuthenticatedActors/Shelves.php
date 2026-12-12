<?php

declare(strict_types=1);

namespace Tests\Fixtures\AuthenticatedActors;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;

final readonly class StockShelfCommand extends Command
{
    public function __construct(
        public string $actorId,
    ) {}
}

final readonly class LabelShelfCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}

final readonly class StockShelfHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current) {}
}
