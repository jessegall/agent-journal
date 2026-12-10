<?php

declare(strict_types=1);

namespace Domain\Plans\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a plan, its phases or their tasks.
 */
abstract readonly class PlanCommand extends Command {}
