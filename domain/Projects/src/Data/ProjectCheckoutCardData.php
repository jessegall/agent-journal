<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of an agent's folder in a project: the project folder or a separate copy, and whether it is ready.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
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

        return new self($label, $title, $badge, $status, $href)->withIconStatus(self::iconStatusOf($checkout->status));
    }

    /**
     * The folder the agent chose, or why it could not be prepared.
     */
    private static function titleOf(ProjectCheckout $checkout): string
    {
        $mode = $checkout->mode->label();
        $isFailed = $checkout->status->is(ProjectCheckoutStatus::Failed);

        if ($isFailed) {
            return $checkout->failureReason()->getOrElse($mode);
        }

        return $mode;
    }

    /**
     * The state the card's icon shows for the checkout's status.
     */
    private static function iconStatusOf(ProjectCheckoutStatus $status): IconStatus
    {
        return match ($status) {
            ProjectCheckoutStatus::Preparing => IconStatus::Loading,
            ProjectCheckoutStatus::Ready => IconStatus::Open,
            ProjectCheckoutStatus::Failed => IconStatus::Failed,
            ProjectCheckoutStatus::Ended => IconStatus::Faint,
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
