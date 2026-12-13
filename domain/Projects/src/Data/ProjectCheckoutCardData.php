<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Projects\Enums\FolderMode;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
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
            'label' => self::statusLabelOf($checkout->status),
            'tone' => self::toneOf($checkout->status),
        ]);

        $label = __('projects.checkout_card.label', ['name' => $project->name]);
        $title = self::modeLabelOf($checkout->mode);
        $status = self::statusOf($checkout->status);
        $href = route('projects.show', $project->id);

        return new self($label, $title, $badge, $status, $href);
    }

    /**
     * What the badge says for the checkout's status.
     */
    private static function statusLabelOf(ProjectCheckoutStatus $status): string
    {
        return match ($status) {
            ProjectCheckoutStatus::Preparing => __('projects.checkout_card.status.preparing'),
            ProjectCheckoutStatus::Ready => __('projects.checkout_card.status.ready'),
            ProjectCheckoutStatus::Failed => __('projects.checkout_card.status.failed'),
            ProjectCheckoutStatus::Ended => __('projects.checkout_card.status.ended'),
        };
    }

    /**
     * The name of the folder the agent chose.
     */
    private static function modeLabelOf(FolderMode $mode): string
    {
        return match ($mode) {
            FolderMode::ProjectFolder => __('projects.checkout_card.mode.project_folder'),
            FolderMode::SeparateCopy => __('projects.checkout_card.mode.separate_copy'),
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
