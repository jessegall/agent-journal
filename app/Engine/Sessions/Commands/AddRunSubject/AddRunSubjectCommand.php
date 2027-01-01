<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\AddRunSubject;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Has the turn a run is in count for one more subject, as a message about it reached the agent.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class AddRunSubjectCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public string $subject,
    ) {}
}
