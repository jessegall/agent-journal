<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A prepared change was allowed, refused or sent.
 */
readonly class IntegrationChangeUpdated implements IntegrationChangeEvent
{
    public function __construct(public string $changeId, public string $actorId) {}
}
