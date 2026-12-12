<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\ConfirmTwoStep;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Turns two-step sign-in on for the signed-in user, who gave a code that matches their secret.
 */
final readonly class ConfirmTwoStepCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
