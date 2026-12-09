<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Concerns\ResolvesAgentProjects;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SelectedProjectScope;
use PhpOption\Option;

final readonly class ClassifyShellCommandHandler implements CommandHandler
{
    use ResolvesAgentProjects;

    /**
     * @param  ShellCommandClassificationResolver<Option<ShellCommandClassification>>  $classification
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(ShellCommandClassificationResolver::OF_PROGRAM)]
        private ShellCommandClassificationResolver $classification,

        #[Scoped(new SelectedProjectScope())]
        private ProjectResolver $project,

    ) {}

    /**
     * Classifies the program in the agent's project, or in none for an agent working in scratch, and answers the
     * classification's id.
     */
    public function handle(ClassifyShellCommandCommand $command): ShellCommandClassification
    {
        $found = $this->classification->resolve();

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

        $project = $this->project->resolve();

        return $project->createShellCommandClassification($program, $group, $dispatcher);
    }
}
