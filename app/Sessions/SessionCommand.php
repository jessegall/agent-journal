<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Bus\Command;

/**
 * The base every command of the Sessions domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class SessionCommand extends Command implements SessionEntity {}
