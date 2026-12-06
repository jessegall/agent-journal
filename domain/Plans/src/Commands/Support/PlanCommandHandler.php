<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every Plans handler.
 */
abstract readonly class PlanCommandHandler implements CommandHandler {}
