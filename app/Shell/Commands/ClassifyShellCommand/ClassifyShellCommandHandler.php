<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Bus\Contracts\CommandHandler;
use App\Projects\CurrentProject;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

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
        $found = $this->classification->forProgram($command->program)->optional()->resolve();

        if ($found->isDefined()) {
            return self::movedId($found, $command);
        }

        return $this->createdId($command);
    }

    /**
     * Moves the program's classification to the command's group and answers its id.
     *
     * @param  Option<ShellCommandClassification>  $found
     */
    private static function movedId(Option $found, ClassifyShellCommandCommand $command): string
    {
        $existing = $found->get();
        $existing->moveTo($command->group, $command->actor());

        return $existing->id;
    }

    /**
     * Classifies the program in the command's group: in the scratch space for an agent with no project, else in its
     * project; answers the new classification's id.
     */
    private function createdId(ClassifyShellCommandCommand $command): string
    {
        $dispatcher = $command->actor();
        $program = $command->program;
        $group = $command->group;

        if ($this->projects->selection()->isForUnassignedAgent()) {
            $classification = ShellCommandClassification::createForScratch($program, $group, $dispatcher);

            return $classification->id;
        }

        $project = $this->project->find();
        $classification = $project->createShellCommandClassification($program, $group, $dispatcher);

        return $classification->id;
    }
}
