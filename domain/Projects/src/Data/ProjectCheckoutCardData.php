<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Projects\Enums\FolderMode;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
use App\Http\Enums\IconMark;
use App\Http\Enums\RecordCardStatus;
use App\Http\Enums\StateTone;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of an agent's folder in a project: the project folder or a separate copy, and whether it is ready.
 */
#[TypeScript]
final class ProjectCheckoutCardData extends RecordCardData
{
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
    ) {
        parent::__construct($label, $title, Icon::Project, $badge, $status, $href);
    }

    /**
     * The card of the checkout, named after its project.
     */
    public static function fromProjectCheckout(ProjectCheckout $checkout): self
    {
        $project = $checkout->project;

        $badge = ReaderStateData::from([
            'label' => $checkout->status->label(),
            'tone' => self::toneOf($checkout->status),
        ]);

        $label = __('projects.checkout_card.label', ['name' => $project->name]);
        $title = self::titleOf($checkout);
        $status = self::statusOf($checkout->status);
        $href = route('projects.show', $project->id);

        $card = new self($label, $title, $badge, $status, $href);

        return $card->withMark(self::markOf($checkout->status));
    }

    /**
     * The name of the folder the agent chose.
     */
    public static function modeLabelOf(FolderMode $mode): string
    {
        return match ($mode) {
            FolderMode::ProjectFolder => __('projects.checkout_card.mode.project_folder'),
            FolderMode::SeparateCopy => __('projects.checkout_card.mode.separate_copy'),
            FolderMode::Worktree => __('projects.checkout_card.mode.worktree'),
        };
    }

    /**
     * The folder the agent chose, or why it could not be prepared.
     */
    private static function titleOf(ProjectCheckout $checkout): string
    {
        $mode = self::modeLabelOf($checkout->mode);
        $isFailed = $checkout->status->is(ProjectCheckoutStatus::Failed);

        if ($isFailed) {
            return $checkout->failureReason()->getOrElse($mode);
        }

        return $mode;
    }

    /**
     * The mark on the card's icon for the checkout's status: busy while it is prepared.
     */
    private static function markOf(ProjectCheckoutStatus $status): IconMark
    {
        return match ($status) {
            ProjectCheckoutStatus::Preparing => IconMark::Busy,
            ProjectCheckoutStatus::Ready => IconMark::Done,
            ProjectCheckoutStatus::Failed => IconMark::Failed,
            ProjectCheckoutStatus::Ended => IconMark::Ended,
        };
    }

    /**
     * The tone of the badge for the checkout's status.
     */
    private static function toneOf(ProjectCheckoutStatus $status): StateTone
    {
        return match ($status) {
            ProjectCheckoutStatus::Preparing => StateTone::Busy,
            ProjectCheckoutStatus::Ready => StateTone::Good,
            ProjectCheckoutStatus::Failed => StateTone::Danger,
            ProjectCheckoutStatus::Ended => StateTone::Quiet,
        };
    }

    /**
     * Whether the card is still open, waits, or has ended.
     */
    private static function statusOf(ProjectCheckoutStatus $status): RecordCardStatus
    {
        return match ($status) {
            ProjectCheckoutStatus::Preparing => RecordCardStatus::Waiting,
            ProjectCheckoutStatus::Ready, ProjectCheckoutStatus::Failed => RecordCardStatus::Open,
            ProjectCheckoutStatus::Ended => RecordCardStatus::Ended,
        };
    }
}
