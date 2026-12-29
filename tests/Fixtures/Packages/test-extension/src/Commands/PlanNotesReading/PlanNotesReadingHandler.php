<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\PlanNotesReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\PlanNotesReadingData;
use Domain\TestExtension\Models\Note;

#[Handles(PlanNotesReadingCommand::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class PlanNotesReadingHandler extends CommandHandler
{
    /**
     * How many notes get a task at most.
     */
    private const int NOTES_LIMIT = 10;

    public function __construct(private PlansApi $plans) {}

    /**
     * Writes the plan with a task for each of the newest notes.
     */
    public function handle(PlanNotesReadingData $data): void
    {
        $titles = Note::query()->latest('id')->limit(self::NOTES_LIMIT)->pluck('title')->all();
        $phase = new PlannedPhase(
            __('test_extension.plan.phase'),
            __('test_extension.plan.goal'),
            array_values(array_map($this->readingOf(...), $titles)),
        );

        $this->plans->write(
            $data->agent,
            __('test_extension.plan.title'),
            __('test_extension.plan.brief'),
            $data->project,
            [$phase],
            PlanApproval::OfSignedInUser,
        );
    }

    private function readingOf(string $title): PlannedTask
    {
        return new PlannedTask(__('test_extension.plan.task', ['title' => $title]), $title);
    }
}
