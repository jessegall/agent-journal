<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Signs a box as the actor that runs it.
 *
 * @extends Command<string>
 */
final readonly class SignBoxCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
