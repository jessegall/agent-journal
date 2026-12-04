<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Shell\Models\ShellCommandClassification;

final readonly class ClassifyShellCommandHandler implements CommandHandler
{
    public function __construct(private SelectedProject $project) {}

    /**
     * Classifies the program in the agent's project and answers the classification's id.
     */
    public function handle(ClassifyShellCommandCommand $command): string
    {
        $dispatcher = $command->dispatchedBy();
        $earlier = ShellCommandClassification::findOfProgram($command->program);

        if ($earlier !== null) {
            $earlier->moveTo($command->group, $dispatcher);

            return $earlier->id;
        }

        $project = $this->project->find();

        return ShellCommandClassification::create($project, $command->program, $command->group, $dispatcher)->id;
    }
}
