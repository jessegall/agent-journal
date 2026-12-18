<?php

declare(strict_types=1);

namespace Domain\Memory\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a memory.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class MemoryCommand extends Command {}
