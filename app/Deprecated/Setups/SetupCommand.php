<?php

declare(strict_types=1);

namespace App\Deprecated\Setups;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Setups domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class SetupCommand extends Command {}
