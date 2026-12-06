<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Memory domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class MemoryCommand extends Command implements CommandEntity, MemoryEntity {}
