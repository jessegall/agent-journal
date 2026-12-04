<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Bus\Contracts\CommandHandler;
use App\Projects\CurrentProject;
use App\Projects\Models\Project;
use App\Projects\SelectedProject;
use App\Shell\Models\ShellCommandClassification;

final readonly class ClassifyShellCommandHandler implements CommandHandler
{
    public function __construct(private SelectedProject $project, private CurrentProject $projects) {}

    /**
     * Classifies the program in the agent's project, or the journal's own for an agent working in scratch, and answers
     * the classification's id.
     */
    public function handle(ClassifyShellCommandCommand $command): string
    {
        $dispatcher = $command->dispatchedBy();
        $earlier = ShellCommandClassification::findOfProgram($command->program);

        if ($earlier !== null) {
            $earlier->moveTo($command->group, $dispatcher);

            return $earlier->id;
        }

        $project = $this->classifyingProject();

        return ShellCommandClassification::create($project, $command->program, $command->group, $dispatcher)->id;
    }

    /**
     * The project a new classification is filed under: an agent in scratch has none of its own.
     */
    private function classifyingProject(): Project
    {
        if ($this->projects->selection()->isForUnassignedAgent()) {
            return Project::findLocal();
        }

        return $this->project->find();
    }
}
