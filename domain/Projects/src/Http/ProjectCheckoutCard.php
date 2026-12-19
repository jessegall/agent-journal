<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Projects\Data\ProjectCheckoutCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * The card of an agent's folder in a project, in the chat and its dock.
 */
#[ReloadSignal(ProjectEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ProjectCheckoutCard extends RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return ProjectCheckout::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return ProjectCheckoutCardData::class;
    }

    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return ProjectCheckout::query()->findMany($recordIds)->load('project');
    }
}
