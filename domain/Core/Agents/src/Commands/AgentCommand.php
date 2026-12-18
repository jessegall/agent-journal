<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an agent.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class AgentCommand extends Command {}
