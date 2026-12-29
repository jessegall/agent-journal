<?php

declare(strict_types=1);

namespace Domain\Machines\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command of a machine.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class MachineCommand extends Command {}
