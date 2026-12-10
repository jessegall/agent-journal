<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Access domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class AccessCommand extends Command {}
