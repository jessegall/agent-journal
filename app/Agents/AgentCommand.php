<?php

declare(strict_types=1);

namespace App\Agents;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Agents domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class AgentCommand extends Command implements AgentEntity, CommandEntity {}
