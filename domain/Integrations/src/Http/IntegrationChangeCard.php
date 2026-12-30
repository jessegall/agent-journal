<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Integrations\Data\IntegrationChangeCardData;
use Domain\Integrations\Events\IntegrationChangeEvent;
use Domain\Integrations\Models\IntegrationChange;
use Override;

/**
 * The card of a prepared change, which opens the page it is decided on.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(IntegrationChangeEvent::class)]
#[CardOf(IntegrationChange::class, IntegrationChangeCardData::class, showsOnlyWhereMarked: true)]
final readonly class IntegrationChangeCard extends RecordCard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return IntegrationChange::query()->with('account.describedService')->findMany($recordIds);
    }
}
