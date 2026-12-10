<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Bus\Command;

/**
 * The base every command of the Memory domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class MemoryCommand extends Command {}
