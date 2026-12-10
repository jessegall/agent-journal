<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Actors domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ActorCommand extends Command {}
