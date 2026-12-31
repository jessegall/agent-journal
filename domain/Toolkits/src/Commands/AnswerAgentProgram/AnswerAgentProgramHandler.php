<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\AnswerAgentProgram;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Commands\Concerns\AnswersAgentProgram;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\AgentProgramReader;

#[Handles(AnswerAgentProgramCommand::class)]
final readonly class AnswerAgentProgramHandler extends CommandHandler
{
    use AnswersAgentProgram;

    public function __construct(private AgentProgramReader $agents) {}

    /**
     * Ends the image's wait for the program once there is an outcome.
     *
     * @param  AnswerAgentProgramCommand  $command
     * @param  ToolkitImage  $image
     * @return void
     */
    public function handle(AnswerAgentProgramCommand $command, ToolkitImage $image): void
    {
        $this->answerProgramOf($image, $this->agents, $command->failure);
    }
}
