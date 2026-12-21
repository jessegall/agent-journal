<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\PlanStatusAction;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a plan: its number, title and status, with how many of its tasks are done as its value and, under it, what
 * is done, what goes on and what is next.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class PlanCardData extends RecordCardData
{
    /**
     * The component that draws how far the plan is, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/PlanCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  int  $finishedTaskCount
     * @param  int  $taskCount
     * @param  string  $doneLine
     * @param  Option<string>  $currentTask  the title of the first task being worked on
     * @param  Option<string>  $nextTask  the title of the first task nobody started
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly int $finishedTaskCount,
        public readonly int $taskCount,
        public readonly string $doneLine,
        public readonly Option $currentTask,
        public readonly Option $nextTask,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Flag, $badge, $status, $href, $body);
    }

    /**
     * The card of the plan, read with its task counts: its status as the badge, how many tasks are done as its value,
     * and its icon showing the status.
     */
    public static function fromPlan(Plan $plan): self
    {
        $badge = ReaderStateData::from([
            'label' => $plan->status->label(),
            'tone' => $plan->status->tone(),
        ]);

        $status = $plan->status->isEnded() ? RecordCardStatus::Ended : RecordCardStatus::Open;

        $card = new self(
            __('plans.card.from_plan.label', ['number' => $plan->number]),
            $plan->title,
            $badge,
            $status,
            route('plans.show', $plan->id),
            (int) $plan->finished_task_count,
            (int) $plan->task_count,
            trans_choice('plans.card.from_plan.done', (int) $plan->finished_task_count),
            $plan->firstTaskIn(TaskStatus::Started, TaskStatus::Testing, TaskStatus::Blocked)->map(self::titleOf(...)),
            $plan->firstTaskIn(TaskStatus::Open)->map(self::titleOf(...)),
        );

        if ($plan->status->is(PlanStatus::AwaitingApproval)) {
            $values = ['status' => PlanStatus::Approved];
            $approve = PageActionData::ofCommand(PlanStatusAction::Approve->label(), UpdatePlanCommand::class, $plan->id, $values);
            $card = $card->withAction(new Some($approve));
        }

        return $card->withValue(RecordCardValueData::text(self::progressOf($plan)))->withIconStatus($plan->status->iconStatus());
    }

    /**
     * How many of the plan's tasks are done; that it was cancelled or has no tasks, when there is nothing to count.
     */
    private static function progressOf(Plan $plan): string
    {
        $progress = $plan->progressLine();
        $isCounted = $plan->task_count > 0 && $plan->status->isNot(PlanStatus::Cancelled);

        if (! $isCounted) {
            return $progress;
        }

        return __('plans.card.from_plan.progress', [
            'finished' => $plan->finished_task_count,
            'total' => $plan->task_count,
        ]);
    }

    /**
     * The title of the task.
     */
    private static function titleOf(Task $task): string
    {
        return $task->title;
    }
}
