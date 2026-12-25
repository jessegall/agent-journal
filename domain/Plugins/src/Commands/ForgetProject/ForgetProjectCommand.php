<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ForgetProject;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Deletes what the plugins keep of a deleted project: its choices, the checks that ran and the tasks made of findings.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class ForgetProjectCommand extends Command
{
    public function __construct(public string $projectId) {}
}
