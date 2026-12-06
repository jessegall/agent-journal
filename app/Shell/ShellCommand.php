<?php

declare(strict_types=1);

namespace App\Shell;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Shell domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ShellCommand extends Command implements CommandEntity, ShellEntity {}
