<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CloseWorkScope;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\WorkScope;

/**
 * Closes a period of work whose result is there: the actor's next run on the same record begins a new one.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class CloseWorkScopeCommand extends Command
{
    public function __construct(
        #[Target(WorkScope::class)]
        public string $workScopeId,
    ) {}
}
