<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ClassifyShellCommand;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Concerns\ResolvesAgentProjects;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;

/**
 * @deprecated
 */
final readonly class ClassifyShellCommandHandler implements CommandHandler
{
    use ResolvesAgentProjects;

    /**
     * @param  ShellCommandClassificationResolver<Option<ShellCommandClassification>>  $classification
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ShellCommandClassificationResolver $classification,

        private ProjectResolver $project,

    ) {}

    /**
     * Classifies the program in the agent's project, or in none for an agent working in scratch, and answers the
     * classification's id.
     */
    public function handle(ClassifyShellCommandCommand $command): ShellCommandClassification
    {
        $found = $this->classification->ofProgram($command->program)->resolve();

        if ($found->isDefined()) {
            return $this->moveClassification($found, $command);
        }

        $classification = $this->newClassification($command);

        return $classification;
    }

    /**
     * Moves the program's classification to the command's group and answers its id.
     *
     * @param  Option<ShellCommandClassification>  $found
     */
    private function moveClassification(Option $found, ClassifyShellCommandCommand $command): ShellCommandClassification
    {
        $existing = $found->get();
        $existing->moveTo($command->group, $command->actor());

        return $existing;
    }

    /**
     * Classifies the program in the command's group: in the scratch space for an agent with no project, else in its
     * project.
     */
    private function newClassification(ClassifyShellCommandCommand $command): ShellCommandClassification
    {
        $dispatcher = $command->actor();
        $program = $command->program;
        $group = $command->group;

        if ($this->isAgentWithoutProject($dispatcher)) {
            return ShellCommandClassification::createForScratch($program, $group, $dispatcher);
        }

        $project = $this->project->selectedBy($command->projectSelectionKey)->resolve();

        return $project->createShellCommandClassification($program, $group, $dispatcher);
    }
}
