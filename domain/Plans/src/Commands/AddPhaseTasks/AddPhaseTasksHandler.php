<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTasks;

use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Support\Plan\PlanStructureEditor;
use Domain\Tasks\Contracts\TaskVisibility;

// ----------[ Resolver Scopes ]----------

#[Scoped(Phase::class, [
    new IdScope(new EntryValue('command.phaseId')),
])]

// ----------[ Class ]----------

/**
 * Adds the tasks once Tasks confirmed, in one read, that every one exists for the actor and is of the phase's project;
 * one missing or of another project refuses all.
 */
final readonly class AddPhaseTasksHandler extends PlanCommandHandler
{
    /**
     * @param  PhaseResolver<Phase>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private PhaseResolver $phase,

        // ----------[ Dependencies ]----------

        private TaskVisibility $tasks,
        private PlanStructureEditor $structure,

    ) {}

    public function handle(AddPhaseTasksCommand $command): void
    {
        $phase = $this->phase->resolve();
        $this->tasks->requireAllVisibleBeside($command->taskIds, $phase);

        $this->structure->addTasksAtRevision(
            $phase,
            $command->expectedRevision,
            $command->taskIds,
        );
    }
}
