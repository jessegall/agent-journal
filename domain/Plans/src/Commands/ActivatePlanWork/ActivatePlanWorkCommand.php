<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ActivatePlanWork;

use App\Bus\Command;

/**
 * Puts a started plan on the starting agent's stack; only the start runs it.
 *
 * @extends Command<null>
 */
final readonly class ActivatePlanWorkCommand extends Command
{
    public function __construct(public string $planId) {}
}
