<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\AddRunSubjects;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Has the turn a run is in count for more subjects, as a message about them reached the agent.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class AddRunSubjectsCommand extends Command
{
    /**
     * @param  string  $runId
     * @param  list<string>  $subjects
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public array $subjects,
    ) {}
}
