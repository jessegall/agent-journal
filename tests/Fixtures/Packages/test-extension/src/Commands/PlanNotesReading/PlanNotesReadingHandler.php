<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\PlanNotesReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Contracts\PlansApi;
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
    private const int NOTES_LIMIT = 5;

    public function __construct(private PlansApi $plans) {}

    /**
     * Writes the plan with a task for each of the newest notes.
     */
    public function handle(PlanNotesReadingData $data): void
    {
        $titles = Note::query()->latest('id')->limit(self::NOTES_LIMIT)->pluck('title')->all();
        $tasks = array_values(array_map($this->readingOf(...), $titles));

        $phase = [
            'title' => __('test_extension.plan.phase'),
            'goal' => __('test_extension.plan.goal'),
            'tasks' => $tasks,
        ];

        $this->plans->write(
            $data->agent,
            __('test_extension.plan.title'),
            __('test_extension.plan.brief'),
            $data->project,
            [$phase],
            PlanApproval::OfSignedInUser,
        );
    }

    /**
     * The task to read the note with the title.
     *
     * @param  string  $title
     * @return array{title: string, brief: string}
     */
    private function readingOf(string $title): array
    {
        return [
            'title' => __('test_extension.plan.task', ['title' => $title]),
            'brief' => $title,
        ];
    }
}
