<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Processes domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ProcessCommand extends Command implements CommandEntity, ProcessEntity {}
