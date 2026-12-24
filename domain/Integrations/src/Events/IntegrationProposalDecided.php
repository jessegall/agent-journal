<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A proposal ended: it was approved or denied, or a newer one took its place.
 */
final readonly class IntegrationProposalDecided implements IntegrationProposalEvent
{
    public function __construct(public string $proposalId, public string $actorId) {}
}
