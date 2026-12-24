<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An agent proposed an integration that waits for its user.
 */
final readonly class IntegrationProposalCreated implements IntegrationProposalEvent
{
    public function __construct(public string $proposalId, public string $actorId) {}
}
