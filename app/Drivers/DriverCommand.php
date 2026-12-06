<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Drivers domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class DriverCommand extends Command implements CommandEntity, DriverEntity {}
