<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StartProcess;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Data\StartedProcess;
use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Enums\ShellCommandGroup;

/**
 * An agent starts a long command, a build or a test, as a watched run in its own container: the line goes through the
 * shell admission, the run is bound to the agent's session and container, and its output number comes back at once.
 * The same request key answers the same number.
 *
 * @extends ProcessCommand<StartedProcess|ProcessRefusalData>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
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
        public string $line,
        public string $name,
        public string $projectSelectionKey,
        public string|null $folder = null,
        public ReaderDefinition|null $reader = null,
    ) {}
}
