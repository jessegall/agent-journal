<?php

declare(strict_types=1);

namespace Domain\Actors\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command of the Actors domain.
 */
abstract readonly class ActorCommand extends Command {}
