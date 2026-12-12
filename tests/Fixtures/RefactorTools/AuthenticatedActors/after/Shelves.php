<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AuthenticatedActors;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;

final readonly class StockShelfCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
    public function __construct(
        #[Target(Shelf::class)]
        public string $shelfId,
        public string $label,
    ) {}
}

final readonly class DustShelvesCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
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
        return new StockShelfCommand('shelf', 'Fiction');
    }

    public function dust(string $actorId): DustShelvesCommand
    {
        return new DustShelvesCommand();
    }

    public function label(): LabelShelfCommand
    {
        return new LabelShelfCommand('shelf');
    }
}
