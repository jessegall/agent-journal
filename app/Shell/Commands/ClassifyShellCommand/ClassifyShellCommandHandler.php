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
        $found = $this->classification->forProgram($command->program)->optional()->resolve();

        if ($found->isDefined()) {
            $earlier = $found->get();
            $earlier->moveTo($command->group, $dispatcher);

            return $earlier->id;
        }

        if ($this->projects->selection()->isForUnassignedAgent()) {
            return ShellCommandClassification::createWithoutProject($command->program, $command->group, $dispatcher)->id;
        }

        return $this->project->find()->createShellCommandClassification($command->program, $command->group, $dispatcher)->id;
    }
}
