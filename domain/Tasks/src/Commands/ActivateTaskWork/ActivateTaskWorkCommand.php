<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ActivateTaskWork;

use App\Bus\Command;

/**
 * Puts a started task's run on the caller's stack; only a start runs it, as a resume is repeatable read and activates
 * its run itself.
 *
 * @extends Command<null>
 */
final readonly class ActivateTaskWorkCommand extends Command
{
    public function __construct(public string $taskId) {}
}
