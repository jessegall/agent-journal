<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Plans domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class PlanCommand extends Command implements CommandEntity, PlanEntity {}
