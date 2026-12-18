<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a task or its log.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class TaskCommand extends Command {}
