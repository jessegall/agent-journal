<?php

declare(strict_types=1);

namespace Tests\Fixtures\AuthenticatedActors;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\ScopedAuthenticatedCommand;

// A command for one type of actor counts as authenticated: the rule finds nothing here.

final readonly class DustShelfCommand extends Command implements ScopedAuthenticatedCommand
{
    use HasAuthenticatedActor;

    public static function actorType(): string
    {
        return '';
    }
}
