<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command of the Actors domain.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class ActorCommand extends Command {}
