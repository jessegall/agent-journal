<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Sessions domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class SessionCommand extends Command {}
