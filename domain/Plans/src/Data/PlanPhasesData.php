<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ListFactsData;
use App\Http\Support\RecordNumberWriter;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TaskContract;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The phases of a plan as its page shows them: a progress bar split by phase, then each phase with its goal and tasks.
 */
#[TypeScript]
final class PlanPhasesData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $showTasksLabel
     * @param  list<PhaseViewData>  $phases
     */
    public function __construct(
        public readonly string $title,
        public readonly string $showTasksLabel,
        #[DataCollectionOf(PhaseViewData::class)]
        public readonly array $phases,
    ) {}

    /**
     * The phases in order, the first one not finished marked as the phase now once the plan is approved.
     *
     * @param  list<Phase>  $phases
     * @param  array<string, TaskContract>  $summaries  the plan's tasks by their id
     * @param  PlanStatus  $status  how the plan stands
     * @param  array<string, ListFactsData>  $facts  what stands under each task, by its id
     * @return PlanPhasesData
     */
    public static function fromPhases(array $phases, array $summaries, PlanStatus $status, array $facts = []): self
    {
        return self::from([
            'title' => __('plans.phases.title'),
            'showTasksLabel' => __('plans.phases.show_tasks'),
            'phases' => self::viewsOf($phases, $summaries, $status, $facts),
        ]);
    }

    /**
     * The phases, each record their goals name by an id shown by its number, linked to its page.
     */
    public function withNamedRecords(RecordNumberWriter $numbers): self
    {
        $goals = $numbers->textsOf(array_column($this->phases, 'goal'));

        $phases = array_map(
            static fn (PhaseViewData $phase, string $goal): PhaseViewData => $phase->withGoal($goal),
            $this->phases,
            $goals,
        );

        return clone ($this, ['phases' => $phases]);
    }

    /**
     * Each phase as its page shows it, the first one not finished marked as the phase now. Nobody works on a plan that
     * was not approved yet, so none of its phases is.
     *
     * @param  list<Phase>  $phases
     * @param  array<string, TaskContract>  $summaries
     * @param  PlanStatus  $status
     * @param  array<string, ListFactsData>  $facts
     * @return list<PhaseViewData>
     */
    private static function viewsOf(array $phases, array $summaries, PlanStatus $status, array $facts): array
    {
        $current = self::currentPhase($status, $phases, $summaries);
        $views = [];

        foreach ($phases as $phase) {
            $isCurrent = $current->filter(static fn (Phase $now): bool => $now === $phase)->isDefined();

            $views[] = PhaseViewData::fromPhase($phase, $isCurrent, $summaries, $facts);
        }

        return $views;
    }

    /**
     * The first phase not finished; none when every phase is.
     *
     * @param  list<Phase>  $phases
     * @param  array<string, TaskContract>  $summaries
     * @return Option<Phase>
     */
    private static function currentOf(array $phases, array $summaries): Option
    {
        foreach ($phases as $phase) {
            if (! PhaseViewData::isFinished($phase, $summaries)) {
                return new Some($phase);
            }
        }

        return None::create();
    }

    /**
     * The phase that is worked on.
     *
     * @param  PlanStatus  $status
     * @param  list<Phase>  $phases
     * @param  array<string, mixed>  $summaries
     * @return Option<Phase>
     */
    private static function currentPhase(PlanStatus $status, array $phases, array $summaries): Option
    {
        if ($status->needsApproval()) {
            return None::create();
        }

        return self::currentOf($phases, $summaries);
    }
}
