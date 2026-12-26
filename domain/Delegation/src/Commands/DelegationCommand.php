<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command that starts a child agent.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class DelegationCommand extends Command {}
