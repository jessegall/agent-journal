<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartProcess;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\StartedProcess;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Enums\ShellCommandGroup;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * An agent starts a long command, a build or a test, as a watched run in its own container: the line goes through the
 * shell admission, the run is bound to the agent's session and container, and its output number comes back at once.
 * The same request key answers the same number.
 *
 * @extends ProcessCommand<StartedProcess|ProcessRefusalData>
 */
#[RetainedActorRequestKey]
#[HandledBy(StartProcessHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Execute)]
final readonly class StartProcessCommand extends ProcessCommand
{
    /**
     * @param  ShellCommandGroup  $group  What the command is, which classifies the line's programs no rule knows in the
     *                                    same action.
     * @param  string  $name  What the process is, in the words its card shows, such as frontend test suite.
     * @param  ReaderDefinition|null  $reader  The reader the agent wrote for the line's program, kept with that
     *                                         program's classification.
     */
    public function __construct(
        public ShellCommandGroup $group,
        #[Required]
        public string $line,
        #[Required, Max(120)]
        public string $name,
        public ProjectSelection $projects,
        public string|null $folder = null,
        public ReaderDefinition|null $reader = null,
    ) {}
}
