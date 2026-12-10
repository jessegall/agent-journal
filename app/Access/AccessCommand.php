<?php

declare(strict_types=1);

namespace App\Access;

use App\Bus\Command;

/**
 * The base every command of the Access domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class AccessCommand extends Command implements AccessEntity {}
