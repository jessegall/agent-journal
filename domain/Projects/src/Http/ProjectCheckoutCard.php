<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Projects\Data\ProjectCheckoutCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * The card of an agent's folder in a project, in the chat and its dock.
 */
#[ReloadSignal(ProjectEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(ProjectCheckout::class, ProjectCheckoutCardData::class)]
final readonly class ProjectCheckoutCard extends RecordCard
{
    /**
     * The projects of the folders, whose events also cover their folders.
     *
     * {@inheritDoc}
     */
    #[Override]
    public function shownRecords(array $records): array
    {
        $checkoutIds = array_column($records, 'id');
        $projectIds = ProjectCheckout::query()->findMany($checkoutIds)->pluck('project_id')->unique();

        return $projectIds->map(RecordReference::to(Project::class, ?))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return ProjectCheckout::query()->findMany($recordIds)->load('project');
    }
}
