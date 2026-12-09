<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\SuggestPlanGraph;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanWaitSuggester;
use Domain\Tasks\Commands\Support\VersionsTaskGraph;
use Domain\Tasks\Support\TaskGraphVersion;

/**
 * Works out the waits the plan's tasks need from the waits they have now and keeps the suggestion for the actor, in
 * place of what they kept before.
 */
final readonly class SuggestPlanGraphHandler extends PlanCommandHandler
{
    use VersionsTaskGraph;

    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks', 'graphChanges')]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private TaskGraphVersion $version,
        private PlanWaitSuggester $suggester,

    ) {}

    public function handle(SuggestPlanGraphCommand $command): void
    {
        $plan = $this->plan->resolve();

        $actor = $command->actor();

        $ids = $plan->taskIds();
        $tasks = $this->graphTasksOf($ids);
        $edges = $this->graphEdgesOf($tasks, $ids);
        $version = $this->graphVersionOf($tasks, $edges);
        $suggestion = $this->suggester->suggestionFor($plan->phaseNumbersByTask(), $version, $edges);
        $kept = $plan->graphChangeOf($actor);

        if ($kept->isDefined()) {
            $kept->get()->keepSuggestion($suggestion);

            return;
        }

        $plan->createPlanGraphChange($actor, $suggestion);
    }
}
