<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Tasks domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class TaskCommand extends Command implements CommandEntity, TaskEntity {}
