<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command of a terminal.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class TerminalCommand extends Command {}
