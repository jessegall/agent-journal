<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Bus\Contracts\CommandHandler;
use App\Projects\CurrentProject;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ClassifyShellCommandHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellCommandClassificationResolver $classification,

        // ----------[ Dependencies ]----------

        private SelectedProject $project,
        private CurrentProject $projects,

    ) {}

    /**
     * Classifies the program in the agent's project, or in none for an agent working in scratch, and answers the
     * classification's id.
     */
    public function handle(ClassifyShellCommandCommand $command): string
    {
        $dispatcher = $command->actor();
        $program = $command->program;
        $group = $command->group;
        $found = $this->classification->forProgram($program)->optional()->resolve();

        if ($found->isDefined()) {
            $existing = $found->get();
            $existing->moveTo($group, $dispatcher);

            return $existing->id;
        }

        if ($this->projects->selection()->isForUnassignedAgent()) {
            $classification = ShellCommandClassification::createForScratch($program, $group, $dispatcher);

            return $classification->id;
        }

        $project = $this->project->find();

        return $project->createShellCommandClassification($program, $group, $dispatcher)->id;
    }
}
