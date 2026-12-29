<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The user of an account was asked for a repository, or answered.
 */
readonly class RepositoryRequestUpdated implements RepositoryRequestEvent
{
    public function __construct(public string $requestId, public string $inboxId, public string $accountId) {}
}
