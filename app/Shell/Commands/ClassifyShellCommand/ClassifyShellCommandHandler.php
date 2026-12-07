<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Bus\Contracts\CommandHandler;
use App\Projects\CurrentProject;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ShellCommandClassification::class, new PredicateScope('ofProgram', new Bind('program')))]

final readonly class ClassifyShellCommandHandler implements CommandHandler
{
    /**
     * @param  ShellCommandClassificationResolver<Option<ShellCommandClassification>>  $classification
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ShellCommandClassificationResolver $classification,

        // ----------[ Dependencies ]----------

        private SelectedProject $project,
        private CurrentProject $projects,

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

        if ($this->projects->selection()->isForUnassignedAgent()) {
            return ShellCommandClassification::createForScratch($program, $group, $dispatcher);
        }

        $project = $this->project->find();

        return $project->createShellCommandClassification($program, $group, $dispatcher);
    }
}
