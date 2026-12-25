<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Integrations\Data\RepositoryRequestCardData;
use Domain\Integrations\Events\RepositoryRequestEvent;
use Domain\Integrations\Models\RepositoryRequest;
use Override;

/**
 * The card of repositories an agent was refused, or another user wants to reach, with the buttons that answer.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(RepositoryRequestEvent::class)]
#[CardOf(RepositoryRequest::class, RepositoryRequestCardData::class, showsOnlyWhereMarked: true)]
final readonly class RepositoryRequestCard extends RecordCard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return RepositoryRequest::query()->whereKey($recordId)->waiting()->exists();
    }
}
