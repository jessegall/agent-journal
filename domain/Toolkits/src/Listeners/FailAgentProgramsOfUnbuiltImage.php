<?php

declare(strict_types=1);

namespace Domain\Toolkits\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use Domain\Toolkits\Commands\AnswerAgentProgram\AnswerAgentProgramCommand;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Says to who asked for a program that the image of the agent's driver could not be made.
 */
final readonly class FailAgentProgramsOfUnbuiltImage
{
    /**
     * The most agents answered for one driver.
     */
    private const int ANSWERED_LIMIT = 100;

    public function __construct(private CommandBus $commands) {}

    /**
     * Answers each program that waits for a build on the driver.
     */
    public function handle(DriverImageBuildFailed $failed): void
    {
        $waiting = ToolkitImage::query()->awaitingProgramOn($failed->providerKey)->limit(self::ANSWERED_LIMIT);

        foreach ($waiting->get() as $image) {
            $this->commands->dispatch(new AnswerAgentProgramCommand($image->id, new Some($failed->output)));
        }
    }
}
