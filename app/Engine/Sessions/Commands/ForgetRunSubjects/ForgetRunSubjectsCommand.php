<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ForgetRunSubjects;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Has the turn a run is in count only for what the run works for, as a turn that starts anew does.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class ForgetRunSubjectsCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
    ) {}
}
