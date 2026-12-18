<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a piece of instructions a user wrote.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class UserInstructionCommand extends Command {}
