<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\ExtendNotesReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\PlanFilters;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\ExtendNotesReadingData;
use Domain\TestExtension\Exceptions\NotesRefused;

#[Handles(ExtendNotesReadingCommand::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class ExtendNotesReadingHandler extends CommandHandler
{
    public function __construct(private PlansApi $plans) {}

    /**
     * Adds the second look to the first phase, approved only when the signed-in user asked for it.
     */
    public function handle(ExtendNotesReadingData $data): void
    {
        $filters = PlanFilters::all()->withTasks()->only($data->plan);
        $plan = $this->plans->findFirst($filters)->getOrThrow(NotesRefused::withoutPlan());
        $reading = Option::fromValue(array_first($plan->phasesInOrder()))->getOrThrow(NotesRefused::withoutPlan());
        $task = new PlannedTask(__('test_extension.plan.again'), __('test_extension.plan.brief'));
        $report = new PlannedPhase(__('test_extension.plan.report'), __('test_extension.plan.goal'));

        $this->plans->addTasks($data->plan, $reading->id, $data->project, [$task], PlanApproval::OfSignedInUser);
        $this->plans->addPhases($data->plan, $data->project, [$report], PlanApproval::OfSignedInUser);
    }
}
