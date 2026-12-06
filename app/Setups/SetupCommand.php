<?php

declare(strict_types=1);

namespace App\Setups;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Setups domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class SetupCommand extends Command implements CommandEntity, SetupEntity {}
