<?php

declare(strict_types=1);

namespace App\Actors;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Actors domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ActorCommand extends Command implements ActorEntity, CommandEntity {}
