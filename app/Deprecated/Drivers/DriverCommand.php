<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Drivers domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class DriverCommand extends Command {}
